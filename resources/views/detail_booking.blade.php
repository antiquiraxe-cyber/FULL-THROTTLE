<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Detail Booking #BK{{ str_pad($data->id, 3, '0', STR_PAD_LEFT) }}</title>
    <link rel="stylesheet" href="{{ asset('style1.css') }}">
    <link rel="stylesheet" href="{{ asset('detail_booking.css') }}">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</head>
<body>
<div class="container">
    <main class="main" style="width: 100%; margin: 0; padding: 0;">
        <div class="detail-wrapper">
            
            <div class="info-card" id="receipt-box">
                <h3>FULL THROTTLE</h3>
                
                <div class="info-row">
                    <span class="label">ID Booking</span>
                    <span class="value">#BK{{ str_pad($data->id, 3, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="info-row">
                    <span class="label">Pemesan</span>
                    <span class="value">{{ $data->nama_user }}</span>
                </div>
                
                <div class="info-row">
                    <span class="label">Tanggal</span>
                    <span class="value">{{ date('d M Y', strtotime($data->tanggal_booking)) }}</span>
                </div>
                
                <div class="info-row">
                    <span class="label">Jam Sesi</span>
                    <span class="value">{{ date('H:i', strtotime($data->jam_booking)) }} WIB</span>
                </div>
                
                <div class="info-row">
                    <span class="label">Paket Bermain</span>
                    <span class="value">{{ ucfirst($data->nama_paket) }}</span>
                </div>
                
                <div class="info-row">
                    <span class="label">Pemain</span>
                    <span class="value">{{ $data->jumlah_orang }} Orang</span>
                </div>

                <div class="info-row total-row">
                    <span class="label">Total Bayar</span>
                    <span class="value">Rp {{ number_format($data->total_harga, 0, ',', '.') }}</span>
                </div>
                
                <div class="info-row" style="border-bottom: none; justify-content: center; margin-top: 15px;">
                    <span class="status-stamp {{ strtolower($data->status) }}">
                        {{ strtoupper($data->status) }}
                    </span> 
                </div>

                <div class="barcode-section">
                    <div class="barcode-bars">||||||| || |||| ||| ||||</div>
                    <span class="barcode-text">SIMPAN STRUK INI SEBAGAI BUKTI</span>
                    <span class="barcode-text">{{ date('d/m/Y H:i:s', strtotime($data->created_at)) }}</span>
                </div>
            </div>

            <div class="btn-group">
                
                <button id="btn-download" style="width: 100%; padding: 16px; border-radius: 12px; font-weight: 800; font-size: 15px; cursor: pointer; background: #10b981; color: white; border: none; margin-bottom: 15px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2); transition: all 0.2s ease;">
                     Download Struk
                </button>

                <a href="{{ route('booking.history') }}" class="btn-action secondary" style="margin-bottom: 15px;">
                    &larr; Kembali ke Riwayat
                </a>
                
                @if($can_cancel)
                    <form action="{{ route('booking.cancel', $data->id) }}" method="POST" onsubmit="return confirm('Apakah Anda benar-benar yakin ingin membatalkan booking ini?')" style="width: 100%; margin-bottom: 15px;">
                        @csrf
                        <button type="submit" style="width: 100%; padding: 16px; border-radius: 12px; font-weight: 700; font-size: 15px; cursor: pointer; background: #ef4444; color: white; border: none; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);">
                            🚫 Batalkan Booking
                        </button>
                    </form>
                @endif

                @if(empty($data->bukti_transfer) && strtolower($data->status) === 'aktif')
                    <a href="{{ route('pembayaran.index') }}" style="display: block; width: 100%; padding: 16px; border-radius: 12px; font-weight: 700; font-size: 15px; text-align: center; cursor: pointer; text-decoration: none; background: #1d3557; color: white; box-shadow: 0 4px 12px rgba(29, 53, 87, 0.2);">
                        💳 Selesaikan Pembayaran
                    </a>
                @endif
            </div>

        </div>
    </main>
</div>

<script>
    document.getElementById('btn-download').addEventListener('click', function() {
        const receipt = document.getElementById('receipt-box');
        const btn = this;
        const originalText = btn.innerHTML;
        
        // Ubah teks tombol jadi loading sementara
        btn.innerHTML = '⏳ Memproses Struk...';
        btn.style.opacity = '0.7';

        // Setel konfigurasi kualitas gambar
        html2canvas(receipt, {
            scale: 3, // Skala 3x lipat untuk hasil gambar super jernih (HD)
            backgroundColor: "#ffffff", // Latar belakang putih bersih
            useCORS: true
        }).then(canvas => {
            // Proses mengubah struktur HTML ke wujud file Gambar PNG
            let link = document.createElement('a');
            link.download = 'Struk_GoKart_BK{{ str_pad($data->id, 3, "0", STR_PAD_LEFT) }}.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
            
            // Kembalikan tombol seperti semula
            btn.innerHTML = '✅ Berhasil Diunduh!';
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.style.opacity = '1';
            }, 2000);
        });
    });
</script>
</body>
</html>