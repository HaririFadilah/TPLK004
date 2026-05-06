<?php

namespace Database\Seeders;

use App\Support\CredentialDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class Tplk004MahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        $students = [
            ['ABDUL FATTAH KHOLID', '221011401476', 'L', 'fattah'],
            ['ABDUR ROSYID AMRULLAH', '231011401412', 'L', 'rosyid'],
            ['ABU BAKAR RIZIQ', '231011402235', 'L', 'riziq'],
            ['ACHMAD ILLIYYIN ABDULLAH', '231011402363', 'L', 'illiyyin'],
            ['ADRIAN POSMAN IMANUEL', '231011402036', 'L', 'adrian'],
            ['AHMAD DANI FADHLIANSYAH', '231011401524', 'L', 'dani'],
            ['AHMAD FADILLAH', '231011400490', 'L', 'fadillah'],
            ['ALIF AZHAR', '231011402879', 'L', 'alif'],
            ['ANDRIANTO', '231011401396', 'L', 'andrianto'],
            ['DANANG ARDIANSYAH', '231011401410', 'L', 'danang'],
            ['DEFRY SULAEMAN', '231011400477', 'L', 'defry'],
            ['EDELTRUDIS KUE', '231011401624', 'L', 'edeltrudis'],
            ['EKA MUHANA PUTRA', '231011401489', 'L', 'eka'],
            ['FAHMMI FIRMANSYAH', '231011401250', 'L', 'fahmmi'],
            ['GUMILANG ALI PRAYOGI', '231011401944', 'L', 'gumilang'],
            ['HARIS USMAN', '231011401637', 'L', 'haris'],
            ['INTRA SEPRIANSA', '231011400463', 'L', 'intra'],
            ['MANZIS ILHAM MAULANA', '231011400553', 'L', 'manzis'],
            ['MUHAMAD HARIRI FADILAH', '231011401636', 'L', 'hariri'],
            ['MUHAMMAD ADAM FADILAH', '231011401768', 'L', 'adam'],
            ['NABILA PUTRI CANDRA', '231011400526', 'P', 'nabila'],
            ['NADIRA MATONDANG', '231011400809', 'P', 'nadira'],
            ['RANGGA PRIMADILLAH', '231011401595', 'L', 'rangga'],
            ['RIVALDI PRATAMA KURNIA', '231011401394', 'L', 'rivaldi'],
            ['SALIM MAULA AMRULLAH', '231011401365', 'L', 'salim'],
            ['SALSA NABILA', '231011400432', 'P', 'salsa'],
            ['SELVIANTI', '231011401422', 'P', 'selvianti'],
            ['SERINA ADMI YULIANA', '231011400434', 'P', 'serina'],
            ['WILLY ALIJA RAHMAN', '231011400484', 'L', 'willy'],
            ['YAN INDAH SURYA LAOWO', '231011402976', 'P', 'yan'],
        ];

        $hasProdi = Schema::hasColumn('mahasiswa', 'prodi');
        $now = now();
        $created = 0;
        $updated = 0;

        foreach ($students as $index => [$nama, $nim, $jenisKelamin, $nickname]) {
            $data = [
                'nama' => $nama,
                'email' => $nickname . '@tplk004.com',
                'phone' => sprintf('08123456%04d', $index + 1),
                'fakultas' => 'Ilmu Komputer',
                'kelas' => '06TPLK004',
                'semester' => 6,
                'jenis_kelamin' => $jenisKelamin,
                'updated_at' => $now,
            ];

            if ($hasProdi) {
                $data['prodi'] = 'Teknik Informatika';
            }

            $existing = DB::table('mahasiswa')->where('nim', $nim)->first();

            if ($existing) {
                DB::table('mahasiswa')->where('id', $existing->id)->update($data);
                $updated++;

                continue;
            }

            DB::table('mahasiswa')->insert(array_merge($data, [
                'nim' => $nim,
                'password' => Hash::make($this->defaultPassword($nim)),
                'created_at' => $now,
            ]));
            $created++;
        }

        $this->command?->info("TPLK004 mahasiswa seeded. Created: {$created}, updated: {$updated}.");
    }

    private function defaultPassword(string $nim): string
    {
        try {
            return CredentialDefaults::mahasiswaDefaultPassword($nim);
        } catch (RuntimeException) {
            return $nim;
        }
    }
}
