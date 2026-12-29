<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ParticipantController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = Participant::query();
        if ($s = $r->string('q')->trim()->value()) {
            $q->where(fn ($q) => $q->where('name', 'like', "%$s%")->orWhere('student_id', 'like', "%$s%")->orWhere('institution', 'like', "%$s%"));
        }if ($r->filled('archived')) {
            $q->where('archived', $r->input('archived') === '1');
        }if ($r->filled('unit')) {
            $q->where('unit', $r->input('unit'));
        }

return view('participants.index', ['participants' => $q->latest()->paginate(15)->withQueryString()]);
    }

    public function create()
    {
        return view('participants.form', ['participant' => new Participant]);
    }

    public function edit(Participant $pesertum)
    {
        return view('participants.form', ['participant' => $pesertum]);
    }

    public function show(Participant $pesertum)
    {
        return view('participants.show', ['participant' => $pesertum, 'history' => AuditLog::where('subject_type', 'Participant')->where('subject_id', $pesertum->id)->latest()->get()]);
    }

    private function validated(Request $r): array
    {
        return $r->validate(['name' => 'required|string|max:150', 'student_id' => 'required|string|max:100', 'institution' => 'required|string|max:200', 'major' => 'required|string|max:150', 'email' => 'required|email|max:200', 'birth_place'=>'nullable|string|max:150', 'birth_date'=>'nullable|date|before_or_equal:today', 'unit' => 'required|string|max:150', 'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date', 'supervisor' => 'nullable|string|max:150', 'notes' => 'nullable|string|max:500']);
    }

    public function store(Request $r)
    {
        $v = $this->validated($r);
        $p = DB::transaction(function () use ($v) {
            $p = Participant::create($v);
            AuditLog::record('Tambah peserta', $p, $p->name);

            return $p;
        });

        return redirect()->route('peserta.show', $p)->with('success', 'Peserta berhasil ditambahkan.');
    }

    public function update(Request $r, Participant $pesertum)
    {
        $v = $this->validated($r);
        DB::transaction(function () use ($v, $pesertum) {
            $pesertum->update($v);
            AuditLog::record('Edit peserta', $pesertum, $pesertum->name);
        });

        return redirect()->route('peserta.show', $pesertum)->with('success', 'Perubahan peserta disimpan.');
    }

    public function archive(Participant $pesertum)
    {
        DB::transaction(function () use ($pesertum) {
            $pesertum->update(['archived' => ! $pesertum->archived]);
            AuditLog::record($pesertum->archived ? 'Arsip peserta' : 'Aktifkan peserta', $pesertum, $pesertum->name);
        });

        return back()->with('success', 'Status arsip diperbarui.');
    }

    public function destroy(Participant $pesertum)
    {
        // Draft boleh terhapus bersama peserta; sertifikat resmi
        // (Diajukan/Disetujui/Terbit/Dicabut) memblokir hapus.
        $nonDraft = $pesertum->certificates()->where('status', '!=', 'Draft');
        if ($nonDraft->exists()) {
            return back()->withErrors(['participant' => 'Peserta dengan sertifikat yang sudah diajukan/terbit tidak dapat dihapus. Gunakan arsip.']);
        }
        DB::transaction(function () use ($pesertum) {
            AuditLog::record('Hapus peserta', $pesertum, $pesertum->name);
            $pesertum->certificates()->delete();
            $pesertum->delete();
        });

        return redirect()->route('peserta.index')->with('success', 'Peserta dan draft sertifikatnya dihapus.');
    }

    public function complete(Participant $pesertum)
    {
        DB::transaction(function () use ($pesertum) {
            $pesertum->update(['completed_at' => now()]);
            AuditLog::record('Selesaikan magang', $pesertum, 'Magang ditandai selesai.');
        });

        return back()->with('success', 'Peserta ditandai selesai magang.');
    }
}
