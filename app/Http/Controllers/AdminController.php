<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->role !== 'admin') {
            return redirect()->route('dashboard');
        }

        // 0. AUTO UPDATE: Ubah pesanan yang sudah LUNAS tetapi waktunya sudah terlewat menjadi 'selesai'
        DB::table('booking')
            ->where('status', 'aktif')
            ->where('bukti_transfer', 'LUNAS')
            ->whereRaw("CONCAT(tanggal_booking, ' ', jam_booking) < NOW()")
            ->update(['status' => 'selesai']);

        $total_users = DB::table('users')->where('role', 'user')->count();

        // Menghitung booking masuk yang masih aktif dan BELUM di-ACC (LUNAS) oleh admin
        $booking_masuk = DB::table('booking')
            ->where('status', 'aktif')
            ->where(function($query) {
                $query->whereNull('bukti_transfer')
                      ->orWhere('bukti_transfer', '!=', 'LUNAS');
            })
            ->count();

        $booking_selesai = DB::table('booking')->where('status', 'selesai')->count();

        $total_pendapatan = DB::table('booking')->where('status', 'selesai')->sum('total_harga');

        // Menampilkan booking yang statusnya aktif dan butuh validasi (belum LUNAS)
        $pembayaran = DB::table('booking')
            ->join('users', 'booking.user_id', '=', 'users.id')
            ->join('paket_bermain', 'booking.paket_id', '=', 'paket_bermain.id')
            ->where('booking.status', 'aktif')
            ->where(function($query) {
                $query->whereNull('booking.bukti_transfer')
                      ->orWhere('booking.bukti_transfer', '!=', 'LUNAS');
            })
            ->select('booking.*', 'users.nama_lengkap', 'users.email', 'users.nomor_hp', 'paket_bermain.nama_paket')
            ->orderBy('booking.created_at', 'asc')
            ->get();

        return view('admin.dashboard', compact(
            'user',
            'total_users',
            'booking_masuk',
            'booking_selesai',
            'total_pendapatan',
            'pembayaran'
        ));
    }

    public function prosesAksi($action, $id)
    {
        if (Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard');
        }

        if ($action === 'setujui') {
            $booking = DB::table('booking')->where('id', $id)->first();
            if ($booking) {
                // Berikan penanda 'LUNAS' agar status berubah jadi "Siap Bermain"
                DB::table('booking')->where('id', $id)->update([
                    'bukti_transfer' => 'LUNAS'
                ]);
                
                // Tambah riwayat bermain user
                DB::table('users')->where('id', $booking->user_id)->increment('total_bermain');
                
                return redirect()->route('admin.dashboard')->with('success', 'Konfirmasi Berhasil! Booking #BK-' . $id . ' dinyatakan LUNAS & status berubah menjadi Siap Bermain.');
            }
        } elseif ($action === 'tolak') {
            // Jika bukti/konfirmasi palsu, status langsung dialihkan ke dibatalkan
            DB::table('booking')->where('id', $id)->update([
                'status' => 'dibatalkan',
                'bukti_transfer' => 'DITOLAK'
            ]);
            return redirect()->route('admin.dashboard')->with('error', 'Konfirmasi transaksi #BK-' . $id . ' ditolak dan otomatis dibatalkan.');
        }

        return redirect()->route('admin.dashboard');
    }
}