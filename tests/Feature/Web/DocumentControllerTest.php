<?php

use App\Models\Document;
use App\Models\Measure;
use App\Models\User;

// 1x1 transparent PNG
const PNG_PIXEL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

beforeEach(function () {
    $this->storage = sys_get_temp_dir() . '/deming-docs-' . uniqid();
    mkdir($this->storage . '/docs', 0777, true);
    $this->app->useStoragePath($this->storage);

    $this->admin = User::factory()->admin()->create();
    $this->measure = Measure::factory()->create();
});

afterEach(function () {
    array_map('unlink', glob($this->storage . '/docs/*'));
    rmdir($this->storage . '/docs');
    rmdir($this->storage);
});

function storeDocument(Measure $measure, string $filename, string $content): Document
{
    $document = Document::factory()->create([
        'measure_id' => $measure->id,
        'filename' => $filename,
        'size' => strlen($content),
        'hash' => hash('sha256', $content),
    ]);
    file_put_contents(storage_path('docs/' . $document->id), $content);

    return $document;
}

test('preview shows an image inline with its real type', function () {
    $document = storeDocument($this->measure, 'capture.png', base64_decode(PNG_PIXEL));

    $response = $this->actingAs($this->admin)->get("/doc/preview/{$document->id}");

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
    expect($response->headers->get('Content-Security-Policy'))->toContain('sandbox');
});

test('preview shows a PDF inline', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");

    $response = $this->actingAs($this->admin)->get("/doc/preview/{$document->id}");

    $response->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
});

test('preview refuses a file whose content is not an image or a PDF', function () {
    $document = storeDocument($this->measure, 'capture.png', '<html><script>alert(1)</script></html>');

    $this->actingAs($this->admin)->get("/doc/preview/{$document->id}")->assertStatus(415);
});

test('preview refuses an SVG image', function () {
    $document = storeDocument(
        $this->measure,
        'drawing.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
    );

    $this->actingAs($this->admin)->get("/doc/preview/{$document->id}")->assertStatus(415);
});

test('preview returns 404 for a missing document or file', function () {
    $this->actingAs($this->admin)->get('/doc/preview/9999')->assertStatus(404);

    $document = Document::factory()->create(['measure_id' => $this->measure->id]);
    $this->actingAs($this->admin)->get("/doc/preview/{$document->id}")->assertStatus(404);
});

test('preview is forbidden to an auditee not assigned to the control', function () {
    $document = storeDocument($this->measure, 'capture.png', base64_decode(PNG_PIXEL));

    $this->actingAs(User::factory()->auditee()->create())
        ->get("/doc/preview/{$document->id}")
        ->assertStatus(403);
});

test('preview is allowed to an auditee assigned to the control', function () {
    $document = storeDocument($this->measure, 'capture.png', base64_decode(PNG_PIXEL));
    $auditee = User::factory()->auditee()->create();
    $this->measure->users()->attach($auditee->id);

    $this->actingAs($auditee)->get("/doc/preview/{$document->id}")->assertStatus(200);
});

test('preview is forbidden to an API user', function () {
    $document = storeDocument($this->measure, 'capture.png', base64_decode(PNG_PIXEL));

    $this->actingAs(User::factory()->apiUser()->create())
        ->get("/doc/preview/{$document->id}")
        ->assertStatus(403);
});

test('control page shows image thumbnails and document icons', function () {
    $image = storeDocument($this->measure, 'capture.png', base64_decode(PNG_PIXEL));
    $pdf = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    storeDocument($this->measure, 'budget.xlsx', 'xlsx');

    $this->actingAs($this->admin)
        ->get("/bob/show/{$this->measure->id}")
        ->assertStatus(200)
        ->assertSee('src="/doc/preview/' . $image->id . '"', false)
        ->assertSee('data-preview="/doc/preview/' . $pdf->id . '" data-type="pdf"', false)
        ->assertSee('bi-file-earmark-excel', false)
        ->assertSee('docPreviewModal', false);
});

test('document icon depends on the extension', function () {
    $icon = fn (string $filename) => tap(new Document(), fn ($d) => $d->filename = $filename)->icon();

    expect($icon('a.PDF'))->toBe('bi-file-earmark-pdf')
        ->and($icon('a.docx'))->toBe('bi-file-earmark-word')
        ->and($icon('a.jpeg'))->toBe('bi-file-earmark-image')
        ->and($icon('archive.7z'))->toBe('bi-file-earmark-zip')
        ->and($icon('noextension'))->toBe('bi-file-earmark');
});

test('download is allowed to an auditee assigned to the control through a group', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    $auditee = User::factory()->auditee()->create();
    $group = \App\Models\UserGroup::factory()->create();
    $group->users()->attach($auditee->id);
    $this->measure->groups()->attach($group->id);

    $this->actingAs($auditee)->get("/doc/show/{$document->id}")->assertStatus(200);
    $this->actingAs($auditee)->get("/doc/preview/{$document->id}")->assertStatus(200);
});

test('download is allowed to an auditee assigned to the control directly', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    $auditee = User::factory()->auditee()->create();
    $this->measure->users()->attach($auditee->id);

    $this->actingAs($auditee)->get("/doc/show/{$document->id}")->assertStatus(200);
});

test('download is forbidden to an auditee not assigned to the control', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");

    $this->actingAs(User::factory()->auditee()->create())
        ->get("/doc/show/{$document->id}")
        ->assertStatus(403);
});

test('delete is allowed to an auditee assigned to the control through a group', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    $auditee = User::factory()->auditee()->create();
    $group = \App\Models\UserGroup::factory()->create();
    $group->users()->attach($auditee->id);
    $this->measure->groups()->attach($group->id);

    $this->actingAs($auditee)->delete("/doc/delete/{$document->id}")->assertStatus(200);

    $this->assertDatabaseMissing('documents', ['id' => $document->id]);
    expect(file_exists(storage_path('docs/' . $document->id)))->toBeFalse();
});

test('delete is allowed to an auditee assigned to the control directly', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    $auditee = User::factory()->auditee()->create();
    $this->measure->users()->attach($auditee->id);

    $this->actingAs($auditee)->delete("/doc/delete/{$document->id}")->assertStatus(200);

    $this->assertDatabaseMissing('documents', ['id' => $document->id]);
});

test('delete is forbidden to an auditee not assigned to the control', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");

    $this->actingAs(User::factory()->auditee()->create())
        ->delete("/doc/delete/{$document->id}")
        ->assertStatus(403);

    $this->assertDatabaseHas('documents', ['id' => $document->id]);
});

test('delete is forbidden to an assigned auditee once the control is realised', function () {
    $measure = Measure::factory()->done()->create();
    $document = storeDocument($measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    $auditee = User::factory()->auditee()->create();
    $group = \App\Models\UserGroup::factory()->create();
    $group->users()->attach($auditee->id);
    $measure->groups()->attach($group->id);

    $this->actingAs($auditee)->delete("/doc/delete/{$document->id}")->assertStatus(403);

    $this->assertDatabaseHas('documents', ['id' => $document->id]);
});

test('delete refuses a GET request', function () {
    $document = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");

    $this->actingAs($this->admin)->get("/doc/delete/{$document->id}")->assertStatus(405);

    $this->assertDatabaseHas('documents', ['id' => $document->id]);
});

test('document integrity tells a stored, missing or altered file', function () {
    $ok = storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    $missing = Document::factory()->create(['measure_id' => $this->measure->id]);
    $altered = storeDocument($this->measure, 'capture.png', base64_decode(PNG_PIXEL));
    file_put_contents(storage_path('docs/' . $altered->id), 'changed');

    expect($ok->integrity())->toBe(Document::INTEGRITY_OK)
        ->and($missing->integrity())->toBe(Document::INTEGRITY_MISSING)
        ->and($altered->integrity())->toBe(Document::INTEGRITY_ALTERED);
});

test('control page warns about a missing or altered evidence file', function () {
    storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");

    $this->actingAs($this->admin)
        ->get("/bob/show/{$this->measure->id}")
        ->assertStatus(200)
        ->assertDontSee(trans('cruds.document.integrity.missing'))
        ->assertDontSee(trans('cruds.document.integrity.altered'));

    $missing = Document::factory()->create([
        'measure_id' => $this->measure->id,
        'filename' => 'lost.png',
    ]);
    $altered = storeDocument($this->measure, 'budget.xlsx', 'xlsx');
    file_put_contents(storage_path('docs/' . $altered->id), 'changed');

    $this->actingAs($this->admin)
        ->get("/bob/show/{$this->measure->id}")
        ->assertStatus(200)
        ->assertSee(trans('cruds.document.integrity.missing'))
        ->assertSee(trans('cruds.document.integrity.altered'))
        ->assertDontSee('src="/doc/preview/' . $missing->id . '"', false);
});

test('check page shows the state of each stored file', function () {
    storeDocument($this->measure, 'report.pdf', "%PDF-1.4\n%%EOF\n");
    Document::factory()->create(['measure_id' => $this->measure->id]);
    $altered = storeDocument($this->measure, 'budget.xlsx', 'xlsx');
    file_put_contents(storage_path('docs/' . $altered->id), 'changed');

    $this->actingAs($this->admin)
        ->get('/doc/check')
        ->assertStatus(200)
        ->assertSee('>OK<', false)
        ->assertSee('MISSING')
        ->assertSee('HASH FAILS');
});
