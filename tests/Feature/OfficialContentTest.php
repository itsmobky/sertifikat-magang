<?php
namespace Tests\Feature;

use App\Support\Evaluation;
use App\Models\{Certificate, Participant, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_continuous_official_predicates_and_groups(): void
    {
        foreach ([0=>'Kurang Sekali',29=>'Kurang Sekali',30=>'Kurang',50=>'Kurang',51=>'Cukup',64=>'Cukup',65=>'Baik',79=>'Baik',80=>'Baik Sekali',100=>'Baik Sekali'] as $score=>$label) {
            $this->assertSame($label, Evaluation::predicate($score));
        }
        foreach ([[29.99,'Kurang Sekali'],[50.99,'Kurang'],[64.99,'Cukup'],[79.99,'Baik']] as [$score,$label]) $this->assertSame($label,Evaluation::predicate($score));
        $items=Evaluation::normalizeItems(null);
        $this->assertCount(10,$items);
        $this->assertSame('prestasi',$items[0]['group']);
        $this->assertSame('etos',$items[5]['group']);
        foreach ($items as &$item) $item['score']=$item['group']==='prestasi'?70:90;
        $this->assertSame(80.0,Evaluation::finalAverage($items));
    }

    public function test_participant_manual_fields_and_indonesian_validation(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Admin']));
        $this->post(route('peserta.store'),[])->assertSessionHasErrors(['name'=>'Kolom Nama wajib diisi.']);
        $data=['name'=>'Fiktif Manual','student_id'=>'MANUAL-1','birth_place'=>'Banjarmasin','birth_date'=>'2005-03-02','institution'=>'Universitas Fiktif','major'=>'Prodi Fiktif','unit'=>'Penempatan diketik bebas','email'=>'manual@example.test','start_date'=>'2026-01-01','end_date'=>'2026-03-05'];
        $this->post(route('peserta.store'),$data)->assertSessionHasNoErrors();
        $p=Participant::firstOrFail();
        $this->assertSame('2005-03-02',$p->birth_date->format('Y-m-d'));
        $this->assertSame('Penempatan diketik bebas',$p->unit);
        $this->get(route('peserta.edit',$p))->assertOk()->assertSee('2005-03-02');
        $this->get(route('peserta.show',$p))->assertOk()->assertSee('Mar');
        $this->assertSame('5 Maret 2026',$p->end_date->translatedFormat('j F Y'));
    }

    public function test_legacy_issued_snapshot_is_not_rewritten(): void
    {
        $p=Participant::create(['name'=>'Arsip Fiktif','student_id'=>'ARCHIVE-1','institution'=>'K','major'=>'TI','unit'=>'U','email'=>'archive@example.test','start_date'=>'2026-01-01','end_date'=>'2026-03-01']);
        $c=Certificate::create(['participant_id'=>$p->id,'reference_code'=>'ARCHIVE','number'=>'LAMA/001','status'=>'Terbit','evaluation_items'=>[['name'=>'Komponen arsip','score'=>82]],'evaluation_final'=>82,'evaluation_predicate'=>'Baik','participant_name'=>'Arsip Fiktif']);
        $before=$c->fresh()->getAttributes();
        $html=view('certificates.pdf',['certificate'=>$c])->render();
        $this->assertStringContainsString('Komponen arsip',$html);
        $this->assertStringNotContainsString('Perancangan dan Pengelolaan Basis Data',$html);
        $this->assertSame('Baik',Evaluation::legacyPredicate(82));
        $this->assertStringContainsString('Jalan RE. Martadinata No. 1 Gedung B Lantai Dasar Banjarmasin Kode Pos 70111', $html);
        $this->assertStringContainsString('contact-location.png', $html);
        $this->assertSame($before,$c->fresh()->getAttributes());
    }

    public function test_back_page_uses_snapshot_identity_without_number_or_evaluator_for_both_versions(): void
    {
        foreach ([1, 2] as $version) {
            $c = new Certificate([
                'content_version'=>$version, 'status'=>'Terbit', 'number'=>'BACK-HIDDEN-123',
                'participant_name'=>'Snapshot Name', 'participant_student_id'=>'SNAP-ID',
                'participant_institution'=>'Snapshot School', 'participant_major'=>'Snapshot Major',
                'participant_unit'=>'Snapshot Placement', 'evaluation_supervisor'=>'Hidden Evaluator',
                'evaluation_supervisor_nip'=>'HIDDEN-NIP', 'evaluation_items'=>[['name'=>'Archived score','score'=>82]],
                'evaluation_final'=>82, 'evaluation_predicate'=>'Baik',
            ]);
            $before = $c->getAttributes();
            $html = view('certificates.pdf', ['certificate'=>$c])->render();
            $dom = new \DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xpath = new \DOMXPath($dom);
            $back = $xpath->query('//section')->item(1);
            $text = $back->textContent;
            foreach (['DAFTAR NILAI','PRAKTIK KERJA LAPANGAN (PKL)/MAGANG','Nama','NIS/NIM/NPM','Sekolah/Universitas','Jurusan/Prodi','Penempatan','Snapshot Name','SNAP-ID','Snapshot School','Snapshot Major','Snapshot Placement'] as $expected) $this->assertStringContainsString($expected,$text);
            foreach (['BACK-HIDDEN-123','Lampiran sertifikat nomor','LAMPIRAN NILAI EVALUASI MAGANG','Evaluator','Pembimbing Lapangan','Hidden Evaluator','HIDDEN-NIP'] as $hidden) $this->assertStringNotContainsString($hidden,$text);
            $this->assertSame(5,$xpath->query('.//table[@class="back-identity"]//tr',$back)->length);
            if ($version === 2) {
                $this->assertStringContainsString('BACK-HIDDEN-123',$xpath->query('//section')->item(0)->textContent);
                $this->assertSame(3,$xpath->query('.//table[contains(@class,"official-group") or @class="official-indicators"]',$back)->length);
            } else {
                $this->assertStringContainsString('Archived score',$text);
                $this->assertStringContainsString('82',$text);
                $pdf = new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'chroot'=>public_path()]);
                $pdf->setBasePath(public_path()); $pdf->loadHtml($html,'UTF-8');
                $pdf->setPaper('A4','landscape'); $pdf->render();
                $this->assertSame(2,$pdf->getCanvas()->get_page_count());
                if ($path=getenv('LEGACY_BACK_PDF_ARTIFACT')) file_put_contents($path,$pdf->output());
            }
            $this->assertSame($before,$c->getAttributes());
        }
    }

    public function test_back_contacts_match_front_text_and_embedded_icons_for_both_versions(): void
    {
        foreach ([1, 2] as $version) {
            $certificate = new Certificate(['content_version'=>$version, 'status'=>'Terbit']);
            $before = $certificate->getAttributes();
            $html = view('certificates.pdf', compact('certificate'))->render();
            $dom = new \DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
            $xpath = new \DOMXPath($dom);
            $contacts = $xpath->query('//section//div[contains(concat(" ",normalize-space(@class)," ")," contacts ")]');
            $this->assertSame(2, $contacts->length);
            $this->assertSame($contacts->item(0)->textContent, $contacts->item(1)->textContent);
            foreach (['Jalan RE. Martadinata No. 1 Gedung B Lantai Dasar Banjarmasin Kode Pos 70111', 'diskominfotik.banjarmasinkota.go.id', 'diskominfotik@banjarmasin.go.id'] as $text) {
                $this->assertStringContainsString($text, $contacts->item(1)->textContent);
            }
            $frontIcons = $xpath->query('.//img', $contacts->item(0));
            $backIcons = $xpath->query('.//img', $contacts->item(1));
            $this->assertSame(3, $backIcons->length);
            foreach (['location', 'globe', 'envelope'] as $i=>$icon) {
                $this->assertSame('contact-'.$icon.'.png', $backIcons->item($i)->getAttribute('alt'));
                $this->assertSame($frontIcons->item($i)->getAttribute('src'), $backIcons->item($i)->getAttribute('src'));
                $this->assertStringStartsWith('data:image/png;base64,', $backIcons->item($i)->getAttribute('src'));
            }
            $this->assertSame($before, $certificate->getAttributes());
        }
    }

    public function test_back_identity_font_is_twelve_points_without_changing_other_typography(): void
    {
        $html = view('certificates.pdf', ['certificate'=>new Certificate(['content_version'=>2])])->render();
        foreach ([
            '.back-identity{width:100%;border-collapse:collapse;font-size:12pt;line-height:1;margin-bottom:3mm}',
            '.h2title{text-align:center;font-size:28pt;',
            '.h2sub{text-align:center;font-size:12pt;',
            'table.nilai{width:100%;border-collapse:collapse;font-size:12.5pt;',
            '.official-group,.official-indicators{width:100%;border-collapse:collapse;font-size:9pt;',
            '.official-indicators{font-size:8pt}',
            '.identity-rows{margin-left:4.4776%;width:95.5224%;border-collapse:collapse;font-size: 19px;',
        ] as $rule) $this->assertStringContainsString($rule, $html);
    }

    public function test_official_manual_issue_and_pdf(): void
    {
        $p=Participant::create(['name'=>'Peserta Fiktif Resmi','student_id'=>'FIXTURE-2026','birth_place'=>'Banjarmasin','birth_date'=>'2005-03-02','institution'=>'Universitas Fiktif','major'=>'Teknik Informatika','unit'=>'Bidang Fiktif','email'=>'fixture@example.test','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        $this->actingAs(User::factory()->create(['role'=>'Admin']));
        $this->post(route('certificates.store'),['participant_id'=>$p->id,'document_date'=>'2026-03-05','evaluation_final'=>100,'evaluation_predicate'=>'Tampered'])->assertSessionHasNoErrors();
        $c=Certificate::firstOrFail();
        $this->assertNull($c->evaluation_final);
        $items=Evaluation::normalizeItems(null);
        foreach ($items as &$item) $item['score']=$item['group']==='prestasi'?70:90;
        $this->put(route('certificates.evaluation',$c),['items'=>$items,'evaluation_supervisor'=>'Evaluator Fiktif','evaluation_final'=>1])->assertSessionHasNoErrors();
        $this->assertSame('80.00',$c->fresh()->evaluation_final);
        $this->post(route('certificates.submit',$c))->assertSessionHasNoErrors();
        $this->post(route('certificates.approve',$c))->assertSessionHasNoErrors();
        $sign=['signatory_name'=>'Pejabat Fiktif','signatory_title'=>'Kepala Dinas Fiktif','signatory_nip'=>'000000000000000000'];
        $this->post(route('certificates.issue',$c),$sign)->assertSessionHasErrors('number');
        $this->post(route('certificates.issue',$c),$sign+['number'=>'800/FIKTIF/III/2026'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('800/FIKTIF/III/2026',$c->number);
        $this->assertSame('000000000000000000',$c->signatory_nip);
        $html=view('certificates.pdf',['certificate'=>$c])->render();
        foreach (['PRESTASI (MUTU HASIL KERJA)','ETOS KERJA','Kwalifikasi','31–64','5 Maret 2026','2 Maret 2005','800/FIKTIF/III/2026'] as $text) $this->assertStringContainsString($text,$html);
        foreach (['CERT-DEMO','BUKAN TTE RESMI','Verifikasi:','localhost','DEMO'] as $text) $this->assertStringNotContainsString($text,$html);
        $dom = new \DOMDocument(); @$dom->loadHTML($html); $xpath = new \DOMXPath($dom);
        $this->assertStringContainsString('Kepala Dinas Komunikasi, Informatika dan Statistik Kota Banjarmasin. Dengan ini menerangkan bahwa', $html);
        $this->assertSame(1, $xpath->query('//div[@class="participant-content"]/table[@class="identity-rows"]/following-sibling::div[@class="desc"]')->length);
        $this->assertSame(5, $xpath->query('//table[@class="identity-rows"]//tr')->length);
        $pdf=new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'chroot'=>public_path()]);
        $pdf->setBasePath(public_path()); $pdf->loadHtml($html,'UTF-8'); $pdf->setPaper('A4','landscape'); $pdf->render();
        $this->assertSame(2,$pdf->getCanvas()->get_page_count());
        if ($path=getenv('OFFICIAL_PDF_ARTIFACT')) file_put_contents($path,$pdf->output());
        foreach (['font-size: 19px', 'font-size: 17px', '.participant-content{position:absolute;top:43%;left:20%;width:72%}', '.identity-rows .label{width:24%}', '.identity-rows td{padding:0;vertical-align:top}', '.desc{margin-top:1mm;', '.official-number{position:absolute;top:35.8%;left:20%;right:20%;text-align:center;font-size:12.5pt}', '.declaration{position:absolute;top:40%;', 'diskominfotik.banjarmasinkota.go.id', 'diskominfotik@banjarmasin.go.id', 'contact-globe.png', 'contact-envelope.png'] as $text) $this->assertStringContainsString($text, $html);
        // In-memory stress fixture: never change the issued participant snapshot.
        $long = clone $c;
        $long->participant_name = 'Muhammad Abdurrahman Pratama Wiranegara Putra Banjarmasin';
        $long->participant_institution = 'Universitas Negeri Fiktif Kalimantan Selatan Fakultas Teknologi Informasi';
        $long->participant_major = 'Teknik Informatika dan Rekayasa Perangkat Lunak Terapan';
        $long->participant_birth_place = 'Kabupaten Hulu Sungai Selatan';
        $longPdf = new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'chroot'=>public_path()]);
        $longPdf->setBasePath(public_path());
        $longPdf->loadHtml(view('certificates.pdf',['certificate'=>$long])->render(), 'UTF-8');
        $longPdf->setPaper('A4','landscape'); $longPdf->render();
        $this->assertSame(2, $longPdf->getCanvas()->get_page_count());
        if ($path=getenv('LONG_PDF_ARTIFACT')) file_put_contents($path,$longPdf->output());
        $other=$c->replicate(['number','reference_code','access_token']); $other->status='Disetujui'; $other->reference_code='DUPLICATE-FIXTURE'; $other->save();
        $this->post(route('certificates.issue',$other),$sign+['number'=>$c->number])->assertSessionHasErrors('number');
        $this->assertSame('Disetujui',$other->fresh()->status);
    }

    public function test_front_page_has_no_stray_rule_or_orphan_period_artifacts(): void
    {
        // The completion sentence must keep its final period glued to the predicate inside an
        // unbreakable span, so it can never wrap alone into a floating dot near the date line.
        $certificate = new Certificate([
            'content_version'=>2, 'status'=>'Terbit', 'evaluation_predicate'=>'Baik Sekali',
            'participant_unit'=>'Bidang Pengelolaan Teknologi Informasi dan Persandian',
        ]);
        $html = view('certificates.pdf', ['certificate'=>$certificate])->render();
        $this->assertStringNotContainsString('<hr', $html);
        $this->assertStringContainsString('<span class="predicate"><b>', $html);
        // The period sits INSIDE the bold element, so dompdf cannot break between it and the predicate.
        $this->assertStringContainsString('.</b></span>', $html);
        $this->assertStringNotContainsString('</b>.</span>', $html);
        $this->assertStringContainsString('.predicate{white-space:nowrap}', $html);
    }

    public function test_page2_contacts_are_positioned_in_bottom_left_footer(): void
    {
        $certificate = new Certificate(['content_version'=>2, 'status'=>'Terbit']);
        $html = view('certificates.pdf', ['certificate'=>$certificate])->render();
        $dom = new \DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $sections = $xpath->query('//section');
        $this->assertSame(2, $sections->length);
        $front = $xpath->query('.//div[contains(concat(" ",normalize-space(@class)," ")," contacts ")]', $sections->item(0));
        $back  = $xpath->query('.//div[contains(concat(" ",normalize-space(@class)," ")," contacts ")]', $sections->item(1));
        // Contacts appear exactly once per page.
        $this->assertSame(1, $front->length);
        $this->assertSame(1, $back->length);
        // Page 1 keeps its approved position untouched; page 2 gets the bottom-left footer class.
        $this->assertStringNotContainsString('contacts-page2', $front->item(0)->getAttribute('class'));
        $this->assertStringContainsString('contacts-page2', $back->item(0)->getAttribute('class'));
        $this->assertStringContainsString('.contacts-page2{', $html);
        $this->assertMatchesRegularExpression('/\.contacts-page2\{[^}]*bottom:\s*\d/', $html);
        $this->assertMatchesRegularExpression('/\.contacts-page2\{[^}]*left:\s*\d/', $html);
        // Contact text and icons remain identical on both pages.
        $this->assertSame($front->item(0)->textContent, $back->item(0)->textContent);
        $this->assertSame(3, $xpath->query('.//img', $back->item(0))->length);
        // Real render still yields exactly two landscape pages.
        $pdf = new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'chroot'=>public_path()]);
        $pdf->setBasePath(public_path()); $pdf->loadHtml($html,'UTF-8');
        $pdf->setPaper('A4','landscape'); $pdf->render();
        $this->assertSame(2, $pdf->getCanvas()->get_page_count());
        if ($path=getenv('AFTER_PDF_ARTIFACT')) file_put_contents($path, $pdf->output());
    }
}
