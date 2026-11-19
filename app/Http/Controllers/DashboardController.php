<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Pegawai;
use App\Models\UnitKerja;

class DashboardController extends Controller
{
    public function index()
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        $totalPegawai = Pegawai::count();
        $totalPns = Pegawai::where('status', 'like', '%PNS%')->count();
        $totalPppk = Pegawai::where('status', 'like', '%PPPK%')->count();
        $persenPns = $totalPegawai > 0 ? round(($totalPns / $totalPegawai) * 100) : 0;
        
        $totalUnitKerja = UnitKerja::count();
        $rataUsia = number_format(Pegawai::where('usia', '>', 0)->avg('usia') ?? 0, 1, ',', '.');
        $usiaTermuda = Pegawai::where('usia', '>', 0)->min('usia') ?? 0;
        $usiaTertua = Pegawai::max('usia') ?? 0;
        $pensiunSegera = Pegawai::pensiunSegera()->count();

        // 1. Distribusi Golongan
        $golI = Pegawai::where('gol', 'like', 'I/%')->count();
        $golII = Pegawai::where('gol', 'like', 'II/%')->count();
        $golIII = Pegawai::where('gol', 'like', 'III/%')->count();
        $golIV = Pegawai::where('gol', 'like', 'IV/%')->count();
        $golPppk = $totalPppk;

        $pctGolI = $totalPegawai > 0 ? round(($golI / $totalPegawai) * 100) : 0;
        $pctGolII = $totalPegawai > 0 ? round(($golII / $totalPegawai) * 100) : 0;
        $pctGolIII = $totalPegawai > 0 ? round(($golIII / $totalPegawai) * 100) : 0;
        $pctGolIV = $totalPegawai > 0 ? round(($golIV / $totalPegawai) * 100) : 0;
        $pctGolPppk = $totalPegawai > 0 ? round(($golPppk / $totalPegawai) * 100) : 0;

        // 2. Distribusi Pendidikan Terakhir
        $pendSma = Pegawai::where(fn($q) => $q->where('tingkat_pendidikan', 'like', '%SLTA%')->orWhere('tingkat_pendidikan', 'like', '%SMA%'))->count();
        $pendD3 = Pegawai::where('tingkat_pendidikan', 'like', '%D-III%')->count();
        $pendS1 = Pegawai::where(fn($q) => $q->where('tingkat_pendidikan', 'like', '%S-1%')->orWhere('tingkat_pendidikan', 'like', '%D-IV%'))->count();
        $pendS2 = Pegawai::where('tingkat_pendidikan', 'like', '%S-2%')->count();
        $pendS3 = Pegawai::where('tingkat_pendidikan', 'like', '%S-3%')->count();

        $pctPendSma = $totalPegawai > 0 ? round(($pendSma / $totalPegawai) * 100) : 0;
        $pctPendD3 = $totalPegawai > 0 ? round(($pendD3 / $totalPegawai) * 100) : 0;
        $pctPendS1 = $totalPegawai > 0 ? round(($pendS1 / $totalPegawai) * 100) : 0;
        $pctPendS2 = $totalPegawai > 0 ? round(($pendS2 / $totalPegawai) * 100) : 0;
        $pctPendS3 = $totalPegawai > 0 ? round(($pendS3 / $totalPegawai) * 100) : 0;

        // 3. Distribusi Gender
        $genderLaki = Pegawai::where('jk', 'L')->count();
        $genderPerempuan = Pegawai::where('jk', 'P')->count();
        $pctLaki = $totalPegawai > 0 ? round(($genderLaki / $totalPegawai) * 100) : 0;
        $pctPerempuan = $totalPegawai > 0 ? (100 - $pctLaki) : 0;

        // 4. Sebaran Kelompok Usia
        $ageUnder25 = Pegawai::where('usia', '>', 0)->where('usia', '<', 25)->count();
        $age25to34 = Pegawai::whereBetween('usia', [25, 34])->count();
        $age35to44 = Pegawai::whereBetween('usia', [35, 44])->count();
        $age45to54 = Pegawai::whereBetween('usia', [45, 54])->count();
        $age55Plus = Pegawai::where('usia', '>=', 55)->count();

        // Sample 6 Pegawai untuk tabel cuplikan
        $samplePegawai = Pegawai::orderBy('id', 'asc')->limit(6)->get();

        return view('dashboard', [
            'totalPegawai' => $totalPegawai,
            'totalPns' => $totalPns,
            'totalPppk' => $totalPppk,
            'persenPns' => $persenPns,
            'totalUnitKerja' => $totalUnitKerja,
            'rataUsia' => $rataUsia,
            'usiaTermuda' => $usiaTermuda,
            'usiaTertua' => $usiaTertua,
            'pensiunSegera' => $pensiunSegera,

            'golonganStats' => [
                'I' => ['count' => $golI, 'pct' => $pctGolI],
                'II' => ['count' => $golII, 'pct' => $pctGolII],
                'III' => ['count' => $golIII, 'pct' => $pctGolIII],
                'IV' => ['count' => $golIV, 'pct' => $pctGolIV],
                'PPPK' => ['count' => $golPppk, 'pct' => $pctGolPppk],
            ],

            'pendidikanStats' => [
                'SMA' => ['count' => $pendSma, 'pct' => $pctPendSma],
                'D3' => ['count' => $pendD3, 'pct' => $pctPendD3],
                'S1' => ['count' => $pendS1, 'pct' => $pctPendS1],
                'S2' => ['count' => $pendS2, 'pct' => $pctPendS2],
                'S3' => ['count' => $pendS3, 'pct' => $pctPendS3],
            ],

            'genderStats' => [
                'laki' => $genderLaki,
                'perempuan' => $genderPerempuan,
                'pct_laki' => $pctLaki,
                'pct_perempuan' => $pctPerempuan,
            ],

            'ageStats' => [
                'under25' => $ageUnder25,
                'age25to34' => $age25to34,
                'age35to44' => $age35to44,
                'age45to54' => $age45to54,
                'age55plus' => $age55Plus,
            ],

            'samplePegawai' => $samplePegawai,
        ]);
    }
}
