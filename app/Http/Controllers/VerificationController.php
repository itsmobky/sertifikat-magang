<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function store(Request $r)
    {
        $v = $r->validate(['reference_code' => 'required|string|max:64']);

        return $this->show(trim($v['reference_code']));
    }

    public function show(string $reference)
    {
        $certificate = Certificate::with('participant')->where('reference_code', $reference)->whereIn('status', ['Terbit', 'Dicabut'])->first();

        return view('public.verification-result', compact('certificate', 'reference'));
    }

    /**
     * Akses via tokenized link yang dibagikan admin. Token hanya sah
     * untuk sertifikat berstatus Terbit; kalau dicabut, tautan mati
     * dan pemilik dokumen harus memakai alur pencarian manual.
     */
    public function showByToken(string $token)
    {
        $certificate = Certificate::with('participant')
            ->where('access_token', $token)
            ->where('status', 'Terbit')
            ->first();
        $reference = $token;

        return view('public.verification-result', compact('certificate', 'reference'));
    }

    public function pdf(Request $request, string $reference)
    {
        $certificate = Certificate::where('reference_code', $reference)
            ->where('status', 'Terbit')->firstOrFail();

        $pdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $pdf->loadHtml(view('certificates.pdf', ['certificate' => $certificate])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = 'sertifikat-'.($certificate->number ? str_replace('/', '-', $certificate->number) : $certificate->reference_code).'.pdf';
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
        ]);
    }
}
