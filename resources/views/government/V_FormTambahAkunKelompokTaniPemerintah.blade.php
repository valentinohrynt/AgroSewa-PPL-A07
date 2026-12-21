@extends('layouts.dashboard-profil-layout')

@section('title', 'Tambah Akun Kelompok Tani')

@section('content-head-title')
<div class="left">
    <h1>Akun Kelompok Tani</h1>
    <ul class="breadcrumb">
        <li>
            <a href="{{route('DashboardPemerintah()')}}">Dashboard</a>
        </li>
        <i class="fas fa-chevron-right"></i>
        <li>
            <a href="{{route('HalAkunKelompokTaniPemerintah()')}}">Akun Kelompok Tani</a>
        </li>
        <i class="fas fa-chevron-right"></i>
        <li>
            <a href="#" class="active">Tambah Data Akun Kelompok Tani</a>
        </li>
    </ul>
</div>
@endsection

@section('sidebar')
<a href="{{route('DashboardPemerintah()')}}" class="logo">
    <img src="{{asset('assets/img/logo/jemberkab_logo_original.png')}}" id="logo-jemberkab" alt="">
    <span id="text-logo">Dinas TPHP</span>
</a>

<ul class="side-menu top">
    <li class="">
        <a href="{{route('DashboardPemerintah()')}}" class="nav-link">
            <i class="fa fa-dashboard"></i>
            <span class="text">Dashboard</span>
        </a>
    </li>
    <li class="active">
        <a href="{{route('HalAkunKelompokTaniPemerintah()')}}" class="nav-link">
            <i class="fas fa-people-group"></i>
            <span class="text">Akun Kelompok Tani</span>
        </a>
    </li>
    <li class="">
        <a href="{{route('HalPengajuanBantuanPemerintah()')}}" class="nav-link">
            <i class="fas fa-chart-simple"></i>
            <span class="text">Pengajuan Bantuan <span id="penyewaan-dot" class="red-dot"></span></span>
        </a>
    </li>
    <li class="">
        <a href="{{route('HalRiwayatPemerintah()')}}" class="nav-link">
            <i class="fas fa-history"></i>
            <span class="text">Riwayat</span>
        </a>
    </li>
</ul>
@endsection

@section('nav')
<i class="fas fa-bars menu-btn"></i>
<li class="dropdown"><a href="#"><i class="fas fa-user"></i></a>
    <ul>
        <li><a href="{{route('HalProfilPemerintah()')}}">Profil <i class="fas fa-user"></i></a></li>
        <li><a data-bs-toggle="modal" data-bs-target="#logoutModal">
                <font style="color: red;">Logout <i class="fas fa-sign-out"></i></font>
            </a></li>
    </ul>
</li>
@endsection

@section('back-button')
<div class="box-info" style="display:flex; justify-content: flex-start;">
    <form id="" action="{{route('HalAkunKelompokTaniPemerintah()')}}">
        @csrf
        <input type="hidden" name="lender_id" value="">
        <button class="btn btn-info" style="width: 10rem;"><i class="fa fa-arrow-left"></i> Kembali</button>
    </form>
</div>
@endsection

@section('content-box-info')
<form id="formEditProfil" action="{{route('SimpanTambahAkunKelompokTani()')}}" method="post">
    @csrf
    <div class="box-info">
        <li style="display: flex; flex-direction: column; align-items: start;">
            <i style="width: 10rem; height: 10rem; font-size: 6rem; position:relative; left: 50%; transform: translateX(-50%);" class="fas fa-person"></i>
            <span class="text-profil">
                <h3 style="text-align: center; padding-bottom: 1rem;">Data Akun</h3>
                <div class="profil">
                    <h4>Nama</h4>
                    <input type="text" name="name" placeholder="Masukkan nama">
                </div>
                <div class="profil">
                    <h4>NIK</h4>
                    <input type="text" name="nik" placeholder="Masukkan NIK">
                </div>
                <div class="profil">
                    <h4>Alamat Email</h4>
                    <input type="email" name="email" placeholder="Masukkan alamat email">
                </div>
                <div class="profil">
                    <h4>Nomor HP</h4>
                    <input type="tel" name="phone" placeholder="Masukkan nomor HP Aktif">
                </div>
                <div class="profil">
                    <h4>Alamat</h4>
                    <select name="district_id" id="district" class="" required
                        <option value="" @selected(!old('district_id'))>Pilih Kecamatan</option>
                        @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected(old('district_id') == $district->id)>{{ $district->name }}</option>
                        @endforeach
                    </select>
                    <select name="village_id" id="village" required>
                        <option value="" @selected(!old('village_id'))>Pilih Desa</option>
                        @foreach ($villages as $village)
                        <option value="{{ $village->id }}" data-district="{{ $village->district_id }}" @selected(old('village_id') == $village->id)>{{ $village->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="street" placeholder="Masukkan alamat (nama jalan)">
                </div>
            </span>
        </li>
        <li style="display: flex; flex-direction: column; align-items: start;">
            <i style="width: 10rem; height: 10rem; font-size: 6rem; position:relative; left: 50%; transform: translateX(-50%);" class="fas fa-right-to-bracket"></i>
            <span class="text-kredensial">
                <h3 style="text-align: center; padding-bottom: 1rem;">Kredensial Login</h3>
                <div class="kredensial">
                    <h4>Username</h4>
                    <input type="text" name="username" placeholder="Masukkan kata username">
                </div>
                <div class="kredensial">
                    <h4>Kata Sandi</h4>
                    <input type="password" name="password" placeholder="Masukkan kata sandi minimal 8 karakter">
                </div>
            </span>
        </li>
    </div>
    <div class="edit-button">
        <button type="submit" class="btn btn-success">Simpan <i class="fas fa-floppy-disk" style="padding-left: 1rem;"></i> </button>
    </div>
</form>
@endsection
@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const district = document.getElementById('district');
    const village = document.getElementById('village');

    if (!district || !village) return;

    function filterVillages() {
        const districtId = district.value;
        const available = [];

        Array.from(village.options).forEach(option => {
            if (option.value === '') {
                option.hidden = false;
                return;
            }

            const matches = option.dataset.district === districtId;
            option.hidden = !matches;

            if (matches) available.push(option);
        });

        if (!available.some(option => option.value === village.value)) {
            village.value = available[0]?.value ?? '';
        }

        village.disabled = available.length === 0;
    }

    district.addEventListener('change', filterVillages);
    filterVillages();
});
</script>

<script>
    $(document).ready(function() {
        function checkEquipmentRequest() {
            $.ajax({
                url: '{{ route('checkEquipmentRequest()') }}'
                , method: 'GET'
                , success: function(response) {
                    
                    if (response === true) {
                        
                        $('#penyewaan-dot').css('display', 'inline-block');
                    } else {
                        $('#penyewaan-dot').css('display', 'none');
                    }
                }
                , error: function(xhr, status, error) {
                    $('#penyewaan-dot').css('display', 'none');
                    console.error('Error checking for new data:', error);
                }
            });
        }
        $('#penyewaan-dot').parent().click(function() {
            $('#penyewaan-dot').css('display', 'none');
        });
        setInterval(checkEquipmentRequest, 15000);
        checkEquipmentRequest();
    });

</script>
@endsection
