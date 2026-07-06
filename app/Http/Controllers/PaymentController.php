<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
private $serverKey;

public function __construct()
{
    $this->serverKey = env('MIDTRANS_SERVER_KEY');
}    /**
     * Menampilkan Daftar Tagihan & Detail Token Snap Midtrans
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        $selectedId = intval($request->query('id', 0));
        
        $snapToken = "";
        $curlError = "";
        $midtransResponse = "";
        $dataBooking = null;

        // 1. QUERY DAFTAR SEMUA TAGIHAN (Lengkap dengan kolom tanggal, jam, dan jumlah orang)
        // Bagian A: Booking milik sendiri
        $myOwnBookings = DB::table('booking as b')
            ->join('paket_bermain as p', 'b.paket_id', '=', 'p.id')
            ->select(
                'b.id', 'b.user_id', 'b.total_harga', 'b.status', 'b.created_at', 
                'b.tanggal_booking', 'b.jam_booking', 'b.jumlah_orang',
                'p.nama_paket', DB::raw('0 as is_partisipan'), DB::raw('p.harga as harga_satuan')
            )
            ->where('b.status', 'aktif')
            ->where('b.user_id', $userId);

        // Bagian B: Booking tempat kita gabung open match
        $allBookings = DB::table('peserta_open_match as pom')
            ->join('booking as b', 'pom.booking_id', '=', 'b.id')
            ->join('paket_bermain as p', 'b.paket_id', '=', 'p.id')
            ->select(
                'b.id', 'b.user_id', 'b.total_harga', 'b.status', 'b.created_at', 
                'b.tanggal_booking', 'b.jam_booking', 'b.jumlah_orang',
                'p.nama_paket', DB::raw('1 as is_partisipan'), DB::raw('p.harga as harga_satuan')
            )
            ->where('b.status', 'aktif')
            ->where('pom.status', 'bergabung')
            ->where('pom.user_id', $userId)
            ->union($myOwnBookings)
            ->orderBy('created_at', 'desc')
            ->get();

        // Ubah tampilan nominal di list kiri jika statusnya hanya numpang join open match
        foreach ($allBookings as $booking) {
            if ($booking->is_partisipan == 1) {
                $booking->total_harga = $booking->harga_satuan;
            }
        }


        // 2. QUERY DETAIL TAGIHAN YANG SEDANG DIKLIK / DIPILIH
        if ($selectedId > 0) {
            // Cek apakah user menduduki role sebagai partisipan di booking ini
            $cekPartisipan = DB::table('peserta_open_match')
                ->where('booking_id', $selectedId)
                ->where('user_id', $userId)
                ->where('status', 'bergabung')
                ->first();

            if ($cekPartisipan) {
                // JIKA USER ADALAH PESERTA YANG GABUNG MATCH
                $dataBooking = DB::table('booking as b')
                    ->join('paket_bermain as p', 'b.paket_id', '=', 'p.id')
                    ->join('users as u', 'b.user_id', '=', 'u.id') // Join ke pembuat booking untuk ambil nama
                    ->select(
                        'b.*', 
                        'p.nama_paket', 'p.harga as harga_satuan', 
                        'u.nama_lengkap', 'u.email', 'u.nomor_hp'
                    )
                    ->where('b.id', $selectedId)
                    ->where('b.status', 'aktif')
                    ->first();

                if ($dataBooking) {
                    $currentUser = DB::table('users')->where('id', $userId)->first();
                    
                    // Paksa harga menjadi harga satuan gokart
                    $hargaBayar = intval($dataBooking->harga_satuan);
                    $dataBooking->total_harga = $hargaBayar; 

                    $existingToken = $cekPartisipan->snap_token;

                    if (!empty($existingToken)) {
                        $snapToken = $existingToken;
                    } else {
                        $midtransUrl = "https://app.sandbox.midtrans.com/snap/v1/transactions";
                        $payload = [
                            'transaction_details' => [
                                'order_id' => 'PARTISIPASI-' . $cekPartisipan->id . '-' . time(),
                                'gross_amount' => $hargaBayar,
                            ],
                            'customer_details' => [
                                'first_name' => $currentUser->nama_lengkap ?? 'Pelanggan',
                                'email'      => $currentUser->email,
                                'phone'      => $currentUser->nomor_hp ?? '',
                            ],
                            'item_details' => [[
                                'id'       => $dataBooking->paket_id,
                                'price'    => $hargaBayar,
                                'quantity' => 1,
                                'name'     => $dataBooking->nama_paket . ' (1 Gokart Join)'
                            ]]
                        ];

                        $snapToken = $this->requestMidtransToken($midtransUrl, $payload);
                        if (!empty($snapToken)) {
                            DB::table('peserta_open_match')->where('id', $cekPartisipan->id)->update(['snap_token' => $snapToken]);
                        }
                    }
                }
            } else {
                // JIKA USER ADALAH PEMILIK UTAMA LAPANGAN
                $dataBooking = DB::table('booking as b')
                    ->join('paket_bermain as p', 'b.paket_id', '=', 'p.id')
                    ->join('users as u', 'b.user_id', '=', 'u.id')
                    ->select(
                        'b.*', 
                        'p.nama_paket', 
                        'u.nama_lengkap', 'u.email', 'u.nomor_hp'
                    )
                    ->where('b.id', $selectedId)
                    ->where('b.status', 'aktif')
                    ->where('b.user_id', $userId)
                    ->first();

                if ($dataBooking) {
                    $hargaBayar = intval($dataBooking->total_harga);

                    if (!empty($dataBooking->snap_token)) {
                        $snapToken = $dataBooking->snap_token;
                    } else {
                        $midtransUrl = "https://app.sandbox.midtrans.com/snap/v1/transactions";
                        $payload = [
                            'transaction_details' => [
                                'order_id' => 'BOOKING-' . $dataBooking->id . '-' . time(),
                                'gross_amount' => $hargaBayar,
                            ],
                            'customer_details' => [
                                'first_name' => $dataBooking->nama_lengkap ?? 'Pelanggan',
                                'email'      => $dataBooking->email,
                                'phone'      => $dataBooking->nomor_hp ?? '',
                            ],
                            'item_details' => [[
                                'id'       => $dataBooking->paket_id,
                                'price'    => $hargaBayar,
                                'quantity' => 1,
                                'name'     => $dataBooking->nama_paket
                            ]]
                        ];

                        $snapToken = $this->requestMidtransToken($midtransUrl, $payload);
                        if (!empty($snapToken)) {
                            DB::table('booking')->where('id', $selectedId)->update(['snap_token' => $snapToken]);
                        }
                    }
                }
            }
        }

        return view('pembayaran', compact('allBookings', 'dataBooking', 'snapToken', 'curlError', 'midtransResponse'));
    }

    /**
     * Helper internal untuk request token snap midtrans via Curl Http
     */
    private function requestMidtransToken($url, $payload)
    {
        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ])->post($url, $payload);

            if ($response->successful()) {
                $result = $response->json();
                return $result['token'] ?? "";
            }
        } catch (\Exception $e) {
            Log::error("Midtrans Error: " . $e->getMessage());
        }
        return "";
    }

    /**
     * Menangani Webhook Notifikasi Otomatis dari Midtrans
     */
    public function webhook(Request $request)
    {
        $data = $request->all();
        if (!$data) return response()->json(['message' => 'Tidak ada data'], 400);

        $orderId = $data['order_id'] ?? '';
        $transactionStatus = $data['transaction_status'] ?? '';
        $statusCode = $data['status_code'] ?? '';
        $grossAmount = $data['gross_amount'] ?? '';
        $signatureKeyMidtrans = $data['signature_key'] ?? '';

        $mySignatureKey = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        if ($mySignatureKey === $signatureKeyMidtrans) {
            $parts = explode('-', $orderId);
            $type = $parts[0] ?? ''; 
            $targetId = $parts[1] ?? null;

            if ($targetId) {
                if ($transactionStatus == 'capture' || $transactionStatus == 'settlement') {
                    if ($type === 'BOOKING') {
                        DB::table('booking')->where('id', $targetId)->update(['status' => 'selesai']);
                    } else if ($type === 'PARTISIPASI') {
                        DB::table('peserta_open_match')->where('id', $targetId)->update(['status' => 'selesai']);
                    }
                } else if (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                    if ($type === 'BOOKING') {
                        DB::table('booking')->where('id', $targetId)->update(['status' => 'dibatalkan']);
                    } else if ($type === 'PARTISIPASI') {
                        DB::table('peserta_open_match')->where('id', $targetId)->update(['status' => 'dibatalkan']);
                    }
                }
                return response()->json(['message' => 'Webhook berhasil diproses'], 200);
            }
        }
        return response()->json(['message' => 'Signature tidak valid!'], 403);
    }
}