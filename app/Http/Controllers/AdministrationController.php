<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use App\Support\Evaluation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdministrationController extends Controller
{
    public function createDraft() { return view('certificates.draft-form', ['participants' => Participant::where('archived', false)->whereNotNull('completed_at')->orderBy('name')->get(), 'certificate' => new Certificate]); }

    public function storeDraft(Request $r) {
        $v=$r->validate(['participant_id'=>['required',Rule::exists('participants','id')->where('archived',false)->whereNotNull('completed_at')],'document_date'=>'required|date','institution_identity'=>['nullable',Rule::in(['Diskominfotik Kota Banjarmasin','Sekretariat Diskominfotik Kota Banjarmasin'])],'evaluation_supervisor'=>'nullable|string|max:150','evaluation_supervisor_nip'=>'nullable|string|max:100','evaluation_final'=>'exclude','evaluation_predicate'=>'exclude','evaluation_items'=>'exclude']);
        $c=DB::transaction(function() use($v){ $p=Participant::findOrFail($v['participant_id']); $c=Certificate::create(array_merge($v,['content_version'=>2,'reference_code'=>'DRAFT-'.str()->upper(str()->random(16)),'status'=>'Draft','participant_name'=>$p->name,'participant_student_id'=>$p->student_id,'participant_institution'=>$p->institution,'participant_major'=>$p->major,'participant_unit'=>$p->unit,'participant_start_date'=>$p->start_date,'participant_end_date'=>$p->end_date,'participant_birth_place'=>$p->birth_place,'participant_birth_date'=>$p->birth_date])); AuditLog::record('Buat draft sertifikat',$c,'Dokumen draft untuk '.$p->name); return $c; }); return redirect()->route('certificates.show',$c)->with('success','Draft disimpan.');
    }

    public function updateDraft(Request $r, Certificate $certificate) { abort_unless($certificate->status==='Draft',403); $v=$r->validate(['document_date'=>'required|date','institution_identity'=>['nullable',Rule::in(['Diskominfotik Kota Banjarmasin','Sekretariat Diskominfotik Kota Banjarmasin'])],'evaluation_supervisor'=>'nullable|string|max:150','evaluation_supervisor_nip'=>'nullable|string|max:100','evaluation_final'=>'exclude','evaluation_predicate'=>'exclude','evaluation_items'=>'exclude']); DB::transaction(function() use($v,$certificate){$locked=Certificate::whereKey($certificate->id)->lockForUpdate()->firstOrFail(); abort_unless($locked->status==='Draft',403); $locked->update(collect($v)->except(['evaluation_items'])->all()); AuditLog::record('Edit draft sertifikat',$locked,'Draft diperbarui.');}); return redirect()->route('certificates.show',$certificate)->with('success','Draft diperbarui.'); }

    public function approval()
    {
        return view('admin.approval', ['certificates' => Certificate::with('participant')->where('status', 'Diajukan')->latest()->paginate(15)]);
    }

    public function updateVerification(Request $request)
    {
        $data = $request->validate(['verification_base_url' => ['nullable', 'string', 'max:200', 'url:http,https', function ($attribute, $value, $fail) {
            $parts = parse_url($value);
            if ($parts === false || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))) {
                $fail('URL dasar tidak boleh berisi kredensial, query, atau fragmen.');
            }
        }]],
            ['verification_base_url.url' => 'URL harus berupa alamat http atau https yang valid.']);
        $value = rtrim($data['verification_base_url'] ?? '', '/');
        $setting = \App\Models\Setting::firstOrNew(['key' => 'verification_base_url']);
        $old = $setting->value;
        $setting->value = $value;
        $setting->save();
        // Pengaturan global ini mengubah QR pada semua unduhan PDF, sehingga
        // wajib ter-audit beserta nilai lama -> baru.
        AuditLog::record('Perbarui URL verifikasi', $setting, ($old !== null && trim((string) $old) !== '' ? $old : '(kosong)').' -> '.($value !== '' ? $value : '(kosong)'));

        return redirect()->route('template')->with('success', 'URL verifikasi disimpan.');
    }

    public function template()
    {
        return view('admin.template', ['identities' => ['Diskominfotik Kota Banjarmasin', 'Sekretariat Diskominfotik Kota Banjarmasin']]);
    }

    public function dashboard()
    {
        $statusCounts = Certificate::selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        // Rekap bulanan dihitung di PHP agar portable (MySQL & SQLite).
        $issuedMonthly = Certificate::where('status', 'Terbit')->whereYear('issued_at', now()->year)->pluck('issued_at')
            ->countBy(fn ($d) => (int) $d->format('n'));
        $avgFinal = Certificate::where('status', 'Terbit')->whereNotNull('evaluation_final')->avg('evaluation_final');
        return view('admin.dashboard', ['total' => Participant::count(), 'active' => Participant::where('archived', false)->count(), 'certificates' => Certificate::where('status', 'Terbit')->count(), 'recent' => Participant::latest()->limit(5)->get(), 'statusCounts' => $statusCounts, 'issuedMonthly' => $issuedMonthly, 'avgFinal' => $avgFinal]);
    }

    public function certificates(Request $r)
    {
        $r->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = Certificate::with('participant');
        if ($r->filled('q')) {
            $s = $r->string('q')->value();
            $q->where(fn ($q) => $q->where('number', 'like', "%$s%")->orWhere('reference_code', 'like', "%$s%"));
        }if ($r->filled('status')) {
            $q->where('status', $r->input('status'));
        }

return view('certificates.index', ['certificates' => $q->latest()->paginate(15)->withQueryString()]);
    }

    public function preview(Certificate $certificate)
    {
        abort_unless($certificate->status === 'Draft', 403);

        return response()->view('certificates.preview', compact('certificate'))->header('Cache-Control', 'private, no-store');
    }

    public function pdf(Certificate $certificate)
    {
        abort_unless(in_array($certificate->status, ['Draft', 'Terbit'], true), 403);
        $html = view('certificates.pdf', compact('certificate'))->render();
        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'chroot' => public_path()]);
        $dompdf->setBasePath(public_path());
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        return response()->streamDownload(fn () => print($dompdf->output()), null, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => \App\Support\CertificateDownload::disposition($certificate),
        ]);
    }

    public function submit(Request $r, Certificate $certificate)
    {
        abort_unless($certificate->status === 'Draft', 403);
        if (! $certificate->participant?->isCompleted()) {
            return back()->withErrors(['submit' => 'Peserta belum menyelesaikan magang. Tandai selesai terlebih dahulu.']);
        }
        $certificate->update(['status' => 'Diajukan']);
        AuditLog::record('Ajukan sertifikat', $certificate, 'Draft diajukan untuk persetujuan.');
        return redirect()->route('certificates.show', $certificate)->with('status', 'Sertifikat diajukan untuk persetujuan.');
    }

    public function approve(Request $r, Certificate $certificate)
    {
        abort_unless($certificate->status === 'Diajukan', 403);
        $certificate->update(['status' => 'Disetujui']);
        AuditLog::record('Setujui sertifikat', $certificate, 'Pengajuan disetujui, siap diterbitkan.');
        return redirect()->route('certificates.show', $certificate)->with('status', 'Sertifikat disetujui.');
    }

    public function updateEvaluation(Request $r, Certificate $certificate)
    {
        abort_unless(in_array($certificate->status, ['Draft', 'Diajukan', 'Disetujui'], true), 403);
        $fixedItems = Evaluation::normalizeItems(($certificate->content_version ?? 1) >= 2 ? $certificate->evaluation_items : null);
        $submitted = $r->input('items', []);
        $r->merge(['items' => array_map(fn ($item, $index) => ['name' => $item['name'], 'group' => $item['group'], 'score' => is_array($submitted) ? ($submitted[$index]['score'] ?? null) : null], $fixedItems, array_keys($fixedItems))]);
        $v = $r->validate([
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:100',
            'items.*.group' => 'required|in:prestasi,etos',
            'items.*.score' => 'required|numeric|decimal:0,2|min:0|max:100',
            'evaluation_supervisor' => 'required|string|max:150',
            'evaluation_supervisor_nip' => 'nullable|string|max:100',
        ]);
        // Nilai akhir = rata-rata sederhana komponen; predikat = turunan angka.
        // Admin tidak mengetik keduanya agar lampiran selalu konsisten.
        $items = Evaluation::normalizeItems($v['items']);
        $final = Evaluation::finalAverage($items);
        $certificate->update([
            'content_version' => 2,
            'evaluation_items' => $items,
            'evaluation_final' => $final,
            'evaluation_predicate' => Evaluation::predicate($final),
            'evaluation_supervisor' => $v['evaluation_supervisor'],
            'evaluation_supervisor_nip' => $v['evaluation_supervisor_nip'] ?? null,
        ]);
        AuditLog::record('Perbarui nilai evaluasi', $certificate, sprintf('Komponen diperbarui; nilai akhir %.2f (%s).', $final, $certificate->evaluation_predicate));
        return redirect()->route('certificates.show', $certificate)->with('status', 'Nilai evaluasi tersimpan.');
    }

    public function destroyCertificate(Request $r, Certificate $certificate)
    {
        abort_unless($certificate->status === 'Draft', 403);
        AuditLog::record('Hapus draft', $certificate, 'Draft dihapus sebelum diterbitkan.');
        $certificate->delete();
        return redirect()->route('certificates.index')->with('status', 'Draft sertifikat dihapus.');
    }

    public function issue(Request $r, Certificate $certificate)
    {
        abort_unless($certificate->status === 'Disetujui', 403);
        if (! $certificate->participant?->isCompleted()) {
            return back()->withErrors(['issue' => 'Peserta belum menyelesaikan magang. Tandai selesai terlebih dahulu.']);
        }
        if (is_null($certificate->evaluation_final) || is_null($certificate->evaluation_predicate) || is_null($certificate->evaluation_supervisor)) {
            return back()->withErrors(['issue' => 'Lengkapi nilai evaluasi (nilai akhir, predikat, nama evaluator) sebelum menerbitkan.']);
        }
        $v = $r->validate(['number' => ['required','string','max:150',Rule::unique('certificates','number')->ignore($certificate->id)], 'signatory_nip' => 'nullable|string|max:100', 'signatory_name' => 'required|string|max:150', 'signatory_title' => 'required|string|max:150']);
        try {
            DB::transaction(function () use ($certificate, $v) {
                $locked = Certificate::whereKey($certificate->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->status === 'Disetujui', 403);
                $locked->update(['status'=>'Terbit','issued_at'=>now(),'reference_code'=>'CERT-DEMO-'.$locked->id.'-'.str()->upper(str()->random(16)),'access_token'=>str()->random(43),'signatory_name'=>$v['signatory_name'],'signatory_title'=>$v['signatory_title'],'signatory_nip'=>$v['signatory_nip']??null,'number'=>$v['number']]);
                AuditLog::record('Terbitkan sertifikat demo', $locked, 'Penerbitan demo tanpa TTE resmi.');
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            throw \Illuminate\Validation\ValidationException::withMessages(['number'=>'Nomor sertifikat sudah digunakan.']);
        }
        return redirect()->route('certificates.show', $certificate)->with('status', 'Sertifikat diterbitkan.');
    }

    public function certificate(Certificate $certificate)
    {
        return view('certificates.show', ['certificate' => $certificate->load(['participant', 'replacement']), 'history' => AuditLog::where('subject_type', 'Certificate')->where('subject_id', $certificate->id)->latest()->get()]);
    }

    public function revoke(Request $r, Certificate $certificate)
    {
        // Batch 3: hanya Admin (middleware role) dan hanya sertifikat Terbit.
        abort_unless($certificate->status === 'Terbit', 403);
        $v = $r->validate(['revocation_reason' => ['required', 'string', 'max:500']]);
        DB::transaction(function () use ($certificate, $v) {
            $locked = Certificate::whereKey($certificate->id)->lockForUpdate()->firstOrFail();
            // Guard status ulang di dalam lock: double revoke atau sertifikat
            // yang berubah status bersamaan ditolak tanpa efek samping.
            abort_unless($locked->status === 'Terbit', 403);
            $locked->update(['status' => 'Dicabut', 'revoked_at' => now(), 'revocation_reason' => $v['revocation_reason']]);
            AuditLog::record('Cabut sertifikat', $locked, 'Alasan: '.$v['revocation_reason']);
        });

        return redirect()->route('certificates.show', $certificate)->with('status', 'Sertifikat dicabut. Tautan verifikasi publik otomatis mati.');
    }

    public function audit(Request $r)
    {
        $q = AuditLog::with('user');
        foreach (['action', 'user_id'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->input($f));
            }
        }if ($r->filled('date')) {
            $r->validate(['date' => 'date']);
            $q->whereDate('created_at', $r->input('date'));
        }

return view('admin.audit', ['logs' => $q->latest()->paginate(20)->withQueryString(), 'users' => User::orderBy('name')->get(), 'actions' => AuditLog::distinct()->pluck('action')]);
    }

    public function profile(Request $r)
    {
        return view('admin.profile', ['user' => $r->user()]);
    }

    public function updateProfile(Request $r)
    {
        $u = $r->user();
        $v = $r->validate(['name' => 'required|string|max:150', 'email' => ['required', 'email', 'max:200', Rule::unique('users')->ignore($u->id)]]);
        // Mengubah email tanpa konfirmasi kata sandi memudahkan pembajakan
        // sesi untuk memindahkan akun; wajib konfirmasi hanya saat email berubah.
        if (strcasecmp($v['email'], (string) $u->email) !== 0) {
            $r->validate(['current_password' => 'required|current_password']);
        }
        DB::transaction(function () use ($u, $v) {
            $u->update($v);
            AuditLog::record('Ubah profil', $u, 'Data profil diperbarui.');
        });

        return back()->with('success', 'Profil diperbarui.');
    }

    public function password(Request $r)
    {
        $v = $r->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(12)]]);
        DB::transaction(function () use ($r, $v) {
            $r->user()->update(['password' => Hash::make($v['password'])]);
            AuditLog::record('Ubah kata sandi', $r->user(), 'Kata sandi diperbarui.');
        });
        $r->session()->regenerate();

        return back()->with('success','Kata sandi diperbarui.');
    }
}
