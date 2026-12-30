<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdempotency
{
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private const MAX_STORED_BYTES = 524288; // 512 KB

    private const TTL_DAYS = 7;

    private static ?bool $tableExists = null;

    public function handle(Request $request, Closure $next): Response
    {
        $method = strtoupper($request->method());
        if (!in_array($method, self::WRITE_METHODS, true)) {
            return $next($request);
        }

        $key = trim((string) $request->header('X-Idempotency-Key', ''));
        if ($key === '') {
            return $next($request);
        }

        if (strlen($key) > 100) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Header X-Idempotency-Key maksimal 100 karakter.',
            ], 400);
        }

        if (self::$tableExists === null) {
            self::$tableExists = Schema::hasTable('idempotency_keys');
        }
        if (!self::$tableExists) {
            return $next($request);
        }

        $userId      = (int) ($request->user()?->id ?? 0);
        $path        = '/' . ltrim($request->path(), '/');
        $requestHash = $this->computeRequestHash($request, $method, $path);
        $now         = Carbon::now();

        // Bersihkan kunci yang sudah kedaluwarsa jika ada dengan key & user yang sama
        DB::table('idempotency_keys')
            ->where('idempotency_key', $key)
            ->where('user_id', $userId)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->delete();

        $inserted = false;
        try {
            DB::table('idempotency_keys')->insert([
                'idempotency_key' => $key,
                'user_id'         => $userId,
                'method'          => $method,
                'path'            => $path,
                'request_hash'    => $requestHash,
                'status'          => 'processing',
                'created_at'      => $now,
                'expires_at'      => $now->copy()->addDays(self::TTL_DAYS),
            ]);
            $inserted = true;
        } catch (QueryException $e) {
            // SQLSTATE 23000 = duplicate key (request sudah pernah masuk)
            if ((string) $e->getCode() !== '23000') {
                throw $e;
            }
        }

        if (!$inserted) {
            $existing = DB::table('idempotency_keys')
                ->where('idempotency_key', $key)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                if ($existing->request_hash !== $requestHash) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'X-Idempotency-Key yang sama tidak boleh digunakan untuk data/endpoint berbeda.',
                    ], 409);
                }

                if ($existing->status === 'processing') {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Transaksi yang sama sedang diproses di server. Tunggu beberapa detik lalu coba lagi.',
                    ], 409);
                }

                $statusCode = (int) ($existing->response_status ?: 200);
                $body       = (string) ($existing->response_body ?? '{"status":"success"}');

                return response($body, $statusCode)
                    ->header('Content-Type', 'application/json')
                    ->header('X-Idempotent-Replayed', '1');
            }
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            // Lepas kunci agar klien dapat melakukan retry jika terjadi error tak terduga
            DB::table('idempotency_keys')
                ->where('idempotency_key', $key)
                ->where('user_id', $userId)
                ->delete();

            throw $e;
        }

        $statusCode = $response->getStatusCode();

        // Jangan kunci permanen jika 5xx (error server sementara) atau 401 (token kedaluwarsa)
        if ($statusCode >= 500 || $statusCode === 401) {
            DB::table('idempotency_keys')
                ->where('idempotency_key', $key)
                ->where('user_id', $userId)
                ->delete();

            return $response;
        }

        $content = (string) $response->getContent();
        if (strlen($content) > self::MAX_STORED_BYTES) {
            $content = json_encode([
                'status'  => $statusCode < 400 ? 'success' : 'error',
                'message' => 'Transaksi sudah diproses sebelumnya.',
            ]);
        }

        DB::table('idempotency_keys')
            ->where('idempotency_key', $key)
            ->where('user_id', $userId)
            ->update([
                'status'          => 'completed',
                'response_status' => $statusCode,
                'response_body'   => $content,
                'expires_at'      => Carbon::now()->addDays(self::TTL_DAYS),
            ]);

        return $response;
    }

    private function computeRequestHash(Request $request, string $method, string $path): string
    {
        $filesMeta = [];
        foreach ($request->allFiles() as $field => $file) {
            if (is_array($file)) {
                $filesMeta[$field] = array_map(
                    fn($f) => [$f->getClientOriginalName(), $f->getSize()],
                    $file
                );
            } elseif ($file) {
                $filesMeta[$field] = [$file->getClientOriginalName(), $file->getSize()];
            }
        }

        $payload = json_encode([
            'method' => $method,
            'path'   => $path,
            'query'  => $request->query(),
            'input'  => $request->post(),
            'files'  => $filesMeta,
        ]);

        return hash('sha256', (string) $payload);
    }
}
