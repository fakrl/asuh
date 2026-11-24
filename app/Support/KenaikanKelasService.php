<?php

namespace App\Support;

use App\Enums\PeristiwaPendidikan;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Models\MasterAnak;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KenaikanKelasService
{
    /**
     * Dapatkan daftar usulan/proposal kenaikan tahun ajaran per anak.
     */
    public function getProposals(string $taAsal, ?string $area = null, ?User $user = null): array
    {
        $taTujuan = TahunAjaran::next($taAsal);
        $kelasAkhir = config('anak_asuh.kelas_akhir', ['SD' => 6, 'SMP' => 9, 'SMA' => 12, 'SMK' => 12]);

        $query = RiwayatPendidikan::query()
            ->with('anak')
            ->where('tahun_ajaran', $taAsal)
            ->whereHas('anak', fn ($q) => $q->whereNull('deleted_at'));

        // Scoping user / area
        if ($user && $user->role === Role::Pic) {
            $query->whereHas('anak', fn ($q) => $q->where('area_aa', $user->area_aa));
        } elseif ($area) {
            $query->whereHas('anak', fn ($q) => $q->where('area_aa', $area));
        }

        $allRecords = $query->get();

        $cutiCount = 0;
        $alreadyInNextCount = 0;
        $proposals = [];

        // Ambil semua anak_id yang sudah ada di taTujuan
        $existingNextAnakIds = RiwayatPendidikan::where('tahun_ajaran', $taTujuan)
            ->pluck('anak_id')
            ->flip()
            ->all();

        foreach ($allRecords as $record) {
            $statusVal = $record->status_program instanceof StatusProgram
                ? $record->status_program->value
                : (string) $record->status_program;

            if ($statusVal === StatusProgram::Cuti->value) {
                $cutiCount++;
                continue;
            }

            if ($statusVal !== StatusProgram::Aktif->value) {
                continue;
            }

            if (isset($existingNextAnakIds[$record->anak_id])) {
                $alreadyInNextCount++;
                continue;
            }

            // Tentukan proposal default
            $tingkat = $record->tingkat instanceof \App\Enums\Tingkat
                ? $record->tingkat->value
                : (string) $record->tingkat;
            $kelas = (int) $record->kelas;
            $sekolah = $record->nama_sekolah;

            $defaultHasil = null;
            $tingkatBaru = $tingkat;
            $kelasBaru = $kelas + 1;
            $sekolahBaru = $sekolah;
            $isManual = false;
            $sekolahWajib = false;

            if ($tingkat === 'Lainnya') {
                $isManual = true;
                $defaultHasil = null;
                $tingkatBaru = null;
                $kelasBaru = null;
                $sekolahBaru = null;
            } elseif (in_array($tingkat, ['SMA', 'SMK']) && $kelas >= ($kelasAkhir[$tingkat] ?? 12)) {
                $defaultHasil = PeristiwaPendidikan::Lulus->value;
                $tingkatBaru = null;
                $kelasBaru = null;
                $sekolahBaru = null;
            } elseif ($tingkat === 'SD' && $kelas >= ($kelasAkhir['SD'] ?? 6)) {
                $defaultHasil = PeristiwaPendidikan::NaikKelas->value;
                $tingkatBaru = 'SMP';
                $kelasBaru = 7;
                $sekolahBaru = '';
                $sekolahWajib = true;
            } elseif ($tingkat === 'SMP' && $kelas >= ($kelasAkhir['SMP'] ?? 9)) {
                $defaultHasil = PeristiwaPendidikan::NaikKelas->value;
                $tingkatBaru = 'SMA';
                $kelasBaru = 10;
                $sekolahBaru = '';
                $sekolahWajib = true;
            } else {
                // Kelas biasa bukan akhir
                $defaultHasil = PeristiwaPendidikan::NaikKelas->value;
                $tingkatBaru = $tingkat;
                $kelasBaru = $kelas + 1;
                $sekolahBaru = $sekolah;
            }

            $proposals[] = [
                'riwayat_id' => $record->id,
                'anak_id' => $record->anak_id,
                'id_anak' => $record->anak->id_anak,
                'nama' => $record->anak->nama_anak,
                'area_aa' => $record->anak->area_aa,
                'tingkat_asal' => $tingkat,
                'kelas_asal' => $kelas,
                'sekolah_asal' => $sekolah,
                'hasil' => $defaultHasil,
                'tingkat_baru' => $tingkatBaru,
                'kelas_baru' => $kelasBaru,
                'sekolah_baru' => $sekolahBaru,
                'alasan_berhenti' => null,
                'is_manual' => $isManual,
                'sekolah_wajib' => $sekolahWajib,
            ];
        }

        return [
            'ta_asal' => $taAsal,
            'ta_tujuan' => $taTujuan,
            'cuti_dilewati' => $cutiCount,
            'sudah_ada_di_tujuan' => $alreadyInNextCount,
            'proposals' => $proposals,
        ];
    }

    /**
     * Eksekusi proposal kenaikan kelas secara atomik.
     *
     * @throws \Throwable
     */
    public function execute(string $taAsal, string $taTujuan, array $items, int $userId): array
    {
        return DB::transaction(function () use ($taAsal, $taTujuan, $items, $userId) {
            $processed = 0;
            $created = 0;
            $updated = 0;

            foreach ($items as $index => $item) {
                $anakId = $item['anak_id'];
                $hasil = $item['hasil'] ?? null;

                if (! $hasil) {
                    throw new InvalidArgumentException("Baris #{$index} (Anak ID {$anakId}): Hasil kenaikan wajib dipilih.");
                }

                $recordAsal = RiwayatPendidikan::where('anak_id', $anakId)
                    ->where('tahun_ajaran', $taAsal)
                    ->first();

                if (! $recordAsal) {
                    throw new InvalidArgumentException("Baris #{$index} (Anak ID {$anakId}): Riwayat pendidikan asal ({$taAsal}) tidak ditemukan.");
                }

                // Cek idempotensi: jika anak sudah ada di TA tujuan, jangan buat baru atau duplicate
                $alreadyExistsNext = RiwayatPendidikan::where('anak_id', $anakId)
                    ->where('tahun_ajaran', $taTujuan)
                    ->exists();

                // 1. Update baris TA asal
                $recordAsal->peristiwa_pendidikan = $hasil;

                if ($hasil === PeristiwaPendidikan::Lulus->value) {
                    $recordAsal->status_program = StatusProgram::Lulus->value;
                } elseif ($hasil === PeristiwaPendidikan::PutusSekolah->value) {
                    if (empty($item['alasan_berhenti'])) {
                        throw new InvalidArgumentException("Baris #{$index} (Anak ID {$anakId}): Alasan berhenti wajib diisi jika Putus Sekolah.");
                    }
                    $recordAsal->status_program = StatusProgram::Keluar->value;
                    $recordAsal->alasan_berhenti = $item['alasan_berhenti'];
                }

                $recordAsal->save();
                $updated++;

                // 2. Insert baris TA tujuan jika naik, tinggal, atau pindah sekolah
                if (in_array($hasil, [
                    PeristiwaPendidikan::NaikKelas->value,
                    PeristiwaPendidikan::TinggalKelas->value,
                    PeristiwaPendidikan::PindahSekolah->value,
                ])) {
                    if ($alreadyExistsNext) {
                        // Skip insert jika sudah ada (idempotent)
                        $processed++;
                        continue;
                    }

                    $tingkatBaru = $item['tingkat_baru'] ?? null;
                    $kelasBaru = $item['kelas_baru'] ?? null;
                    $sekolahBaru = $item['sekolah_baru'] ?? null;

                    if (empty($tingkatBaru) || $kelasBaru === null || $kelasBaru === '' || empty($sekolahBaru)) {
                        throw new InvalidArgumentException("Baris #{$index} (Anak ID {$anakId}): Tingkat, kelas, dan sekolah baru wajib diisi untuk hasil {$hasil}.");
                    }

                    RiwayatPendidikan::create([
                        'anak_id' => $anakId,
                        'tahun_ajaran' => $taTujuan,
                        'tingkat' => $tingkatBaru,
                        'kelas' => (int) $kelasBaru,
                        'nama_sekolah' => trim($sekolahBaru),
                        'status_program' => StatusProgram::Aktif->value,
                        'peristiwa_pendidikan' => null,
                        'tanggal_penetapan' => now()->toDateString(),
                        'pic_input' => $userId,
                    ]);

                    $created++;
                }

                $processed++;
            }

            return [
                'success' => true,
                'processed' => $processed,
                'created' => $created,
                'updated' => $updated,
            ];
        });
    }
}
