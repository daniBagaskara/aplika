<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class LandingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($user = $request->user()) {
            return redirect()->to($this->redirectTargetFor($user));
        }

        $seo = config('seo');
        $siteUrl = $seo['site_url'] ?: rtrim(url('/'), '/');
        $whatsappNumber = $seo['whatsapp_number'] ?: '6288980043860';
        $whatsappDisplay = $seo['whatsapp_display'] ?: '+62 889-8004-3860';
        $trialDays = (int) config('aplika.default_trial_days', 14);
        $academicYear = (string) config('aplika.default_academic_year', '2026/2027');

        $plans = $this->resolvePlans();
        $faqs = $this->faqItems($trialDays);

        $whatsappBaseMessage = "Halo Tim Aplika, saya tertarik mencoba gratis {$trialDays} hari Portal Sekolah Aplika untuk sekolah kami. Mohon info lebih lanjut.";
        $whatsappUrl = $this->buildWhatsappUrl($whatsappNumber, $whatsappBaseMessage);

        return view('public.landing', [
            'seo' => $seo,
            'siteUrl' => $siteUrl,
            'canonicalUrl' => $siteUrl.'/',
            'whatsappNumber' => $whatsappNumber,
            'whatsappDisplay' => $whatsappDisplay,
            'whatsappUrl' => $whatsappUrl,
            'trialDays' => $trialDays,
            'academicYear' => $academicYear,
            'plans' => $plans,
            'faqs' => $faqs,
        ]);
    }

    public function sitemap(): Response
    {
        $siteUrl = config('seo.site_url') ?: rtrim(url('/'), '/');
        $lastmod = now()->toDateString();

        $urls = [
            [
                'loc' => $siteUrl.'/',
                'lastmod' => $lastmod,
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
        ];

        $xml = view('public.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function redirectTargetFor(User $user): string
    {
        if ($user->isSuperAdmin()) {
            return route('super-admin.dashboard');
        }

        if ($user->isStudent()) {
            return route('student.dashboard');
        }

        return route('dashboard');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolvePlans(): array
    {
        $rows = collect();

        try {
            if (Schema::hasTable('plans')) {
                $rows = Plan::query()
                    ->where('is_active', true)
                    ->get()
                    ->sortBy(fn (Plan $plan) => match ($plan->code) {
                        Plan::CODE_BASIC => 1,
                        Plan::CODE_PRO => 2,
                        Plan::CODE_PREMIUM => 3,
                        default => 99,
                    })
                    ->values();
            }
        } catch (Throwable) {
            $rows = collect();
        }

        if ($rows->isEmpty()) {
            return $this->fallbackPlans();
        }

        return $rows->map(function (Plan $plan): array {
            $monthly = (int) round((float) $plan->monthly_price);
            $semester = (int) round((float) $plan->semester_price);
            $annual = (int) round((float) $plan->annual_price);

            return [
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description,
                'max_student_accounts' => $plan->max_student_accounts,
                'allows_student_portal' => $plan->allowsStudentPortal(),
                'monthly_price' => $monthly,
                'semester_price' => $semester,
                'annual_price' => $annual,
                'semester_saving_pct' => $this->savingPercent($monthly * 6, $semester),
                'annual_saving_pct' => $this->savingPercent($monthly * 12, $annual),
                'is_popular' => $plan->code === Plan::CODE_PRO,
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fallbackPlans(): array
    {
        $defaults = [
            [
                'code' => Plan::CODE_BASIC,
                'name' => 'Basic',
                'description' => 'Full akses seluruh layanan administrasi ERP sekolah tanpa batas data & arsip alumni.',
                'max_student_accounts' => 0,
                'allows_student_portal' => false,
                'monthly_price' => 199000,
                'semester_price' => 1090000,
                'annual_price' => 1990000,
                'is_popular' => false,
            ],
            [
                'code' => Plan::CODE_PRO,
                'name' => 'Pro',
                'description' => 'Full administrasi ERP + Portal Siswa aktif hingga 1.000 akun siswa.',
                'max_student_accounts' => 1000,
                'allows_student_portal' => true,
                'monthly_price' => 399000,
                'semester_price' => 2190000,
                'annual_price' => 3990000,
                'is_popular' => true,
            ],
            [
                'code' => Plan::CODE_PREMIUM,
                'name' => 'Premium',
                'description' => 'Full administrasi ERP + Portal Siswa aktif hingga 5.000 akun siswa.',
                'max_student_accounts' => 5000,
                'allows_student_portal' => true,
                'monthly_price' => 799000,
                'semester_price' => 4390000,
                'annual_price' => 7990000,
                'is_popular' => false,
            ],
        ];

        return array_map(function (array $plan): array {
            $plan['semester_saving_pct'] = $this->savingPercent($plan['monthly_price'] * 6, $plan['semester_price']);
            $plan['annual_saving_pct'] = $this->savingPercent($plan['monthly_price'] * 12, $plan['annual_price']);

            return $plan;
        }, $defaults);
    }

    private function savingPercent(int $baseline, int $discounted): int
    {
        if ($baseline <= 0 || $discounted >= $baseline) {
            return 0;
        }

        return (int) round((($baseline - $discounted) / $baseline) * 100);
    }

    private function buildWhatsappUrl(string $number, string $message): string
    {
        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    /**
     * @return array<int, array{q: string, a: string}>
     */
    private function faqItems(int $trialDays): array
    {
        return [
            [
                'q' => 'Apa itu Aplika?',
                'a' => 'Aplika adalah portal sekolah dan aplikasi administrasi sekolah berbasis web (SaaS) yang menyatukan PPDB online, data induk siswa & guru, absensi QR, perizinan, jadwal pelajaran, nilai & e-raport PDF, ujian & kartu ujian, keuangan/SPP, surat-menyurat berverifikasi QR, inventaris aset, hingga Portal Siswa dalam satu platform terpadu.',
            ],
            [
                'q' => 'Jenjang sekolah apa saja yang cocok menggunakan Aplika?',
                'a' => 'Aplika dirancang fleksibel untuk PAUD, TK/RA, SD/MI, SMP/MTs, SMA/MA, SMK, hingga lembaga atau yayasan dengan banyak unit/jenjang sekaligus melalui fitur Multi-Unit.',
            ],
            [
                'q' => 'Apakah semua modul administrasi terbuka di paket Basic?',
                'a' => 'Ya. Seluruh modul administrasi ERP sekolah (PPDB mandiri, data induk, absensi QR, akademik, e-raport, keuangan SPP, surat dinas, inventaris, dan multi-unit) terbuka penuh sejak paket Basic tanpa batas jumlah data siswa maupun arsip alumni. Perbedaan paket Basic, Pro, dan Premium difokuskan pada akses Portal Siswa dan kuota akun siswa aktif.',
            ],
            [
                'q' => 'Apakah siswa perlu mengunduh aplikasi di Play Store untuk membuka Portal Siswa?',
                'a' => 'Tidak wajib. Portal Siswa Aplika mendukung teknologi PWA (Progressive Web App), sehingga siswa dan orang tua dapat langsung membuka lewat browser HP lalu menekan "Pasang di HP" agar tampil seperti aplikasi biasa lengkap dengan QR absensi, jadwal, nilai, kartu ujian, dan tagihan SPP.',
            ],
            [
                'q' => 'Bagaimana keamanan dan pemisahan data antar sekolah?',
                'a' => 'Aplika menggunakan arsitektur multi-tenant dengan isolasi ketat di setiap sekolah. Data siswa, guru, keuangan, surat, dan berkas PPDB satu sekolah tidak dapat diakses oleh sekolah lain. Dokumen penting seperti surat dinas, invoice, kwitansi SPP, dan raport juga dilengkapi kode verifikasi keaslian berbasis QR/HMAC.',
            ],
            [
                'q' => 'Bagaimana cara mencoba gratis dan mulai menggunakan Aplika?',
                'a' => "Klik tombol Coba Gratis untuk terhubung langsung ke tim Aplika melalui WhatsApp. Kami aktifkan masa uji coba gratis selama {$trialDays} hari tanpa komitmen, lengkap dengan fitur Setup Cepat 1-Klik dan template impor Excel agar data siswa lama langsung masuk.",
            ],
            [
                'q' => 'Apakah bisa memindahkan data siswa dan guru dari file Excel?',
                'a' => 'Bisa. Aplika menyediakan template Excel siap pakai untuk impor massal data siswa serta fitur ekspor data dan rekap matriks absensi ke format spreadsheet kapan saja.',
            ],
            [
                'q' => 'Bagaimana cara pembayaran langganan setelah masa uji coba?',
                'a' => 'Pembayaran dapat dipilih per bulan, per semester, atau per tahun dengan harga lebih hemat. Setiap transaksi diterbitkan invoice dan kwitansi PDF resmi yang dapat diverifikasi langsung dari halaman verifikasi dokumen Aplika.',
            ],
        ];
    }
}
