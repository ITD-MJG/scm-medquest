<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function drawn(int $width = 600, int $height = 200): string
{
    ob_start();
    imagepng(imagecreatetruecolor($width, $height));

    return 'data:image/png;base64,'.base64_encode(ob_get_clean());
}

function saveSignature(array $data)
{
    return test()->put(route('app.profile.update'), profileData($data));
}

/** @return array{0: int, 1: int, mime: string} */
function storedImage(string $path): array
{
    return getimagesizefromstring(Storage::disk('local')->get($path));
}

it('offers drawing and uploading a signature', function () {
    $this->withoutVite()->actingAs(uiUser())->get(route('app.profile'))->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('data-signature-canvas', false)->assertSee('name="signature_data"', false)
        ->assertSee('name="signature_file"', false)->assertDontSee('Remove signature');
});

it('saves a drawn signature as a png', function () {
    $this->actingAs($user = uiUser());

    saveSignature(['signature_data' => drawn()])->assertSessionHasNoErrors();

    $path = $user->refresh()->signature;
    expect($path)->toStartWith('signatures/')->toEndWith('.png')
        ->and(storedImage($path)['mime'])->toBe('image/png');
});

it('converts an uploaded jpg to png, fitted within 800x400', function () {
    $this->actingAs($user = uiUser());

    saveSignature(['signature_file' => UploadedFile::fake()->image('sign.jpg', 1600, 400)])->assertSessionHasNoErrors();

    [$width, $height] = $image = storedImage($user->refresh()->signature);
    expect($image['mime'])->toBe('image/png')->and([$width, $height])->toBe([800, 200]);
});

it('replaces the old file and keeps it when nothing new is sent', function () {
    $this->actingAs($user = uiUser());
    saveSignature(['signature_data' => drawn()]);
    $first = $user->refresh()->signature;

    saveSignature(['signature_data' => '']);
    expect($user->refresh()->signature)->toBe($first);

    saveSignature(['signature_data' => drawn(300, 100)]);
    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($user->refresh()->signature);
});

it('removes the signature', function () {
    $this->actingAs($user = uiUser());
    saveSignature(['signature_data' => drawn()]);
    $path = $user->refresh()->signature;

    $this->withoutVite()->get(route('app.profile'))->assertSee('Remove signature');
    $this->delete(route('app.profile.signature.destroy'))->assertRedirect(route('app.profile'));

    expect($user->refresh()->signature)->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

it('serves only the signed-in user their own signature', function () {
    $this->actingAs($owner = uiUser());
    saveSignature(['signature_data' => drawn()]);

    $this->get(route('app.profile.signature'))->assertOk()->assertHeader('content-type', 'image/png');
    $this->actingAs(uiUser())->get(route('app.profile.signature'))->assertNotFound();
});

it('deletes the file with the user', function () {
    $this->actingAs($user = uiUser());
    saveSignature(['signature_data' => drawn()]);
    $path = $user->refresh()->signature;

    $user->delete();

    Storage::disk('local')->assertMissing($path);
});

it('refuses', function (Closure $data, string $field) {
    $this->actingAs($user = uiUser());

    saveSignature($data())->assertSessionHasErrors($field);

    expect($user->refresh()->signature)->toBeNull()->and($user->name)->not->toBe('New Name');
})->with([
    'a non image' => [fn () => ['signature_file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], 'signature_file'],
    'a file over 2 MB' => [fn () => ['signature_file' => UploadedFile::fake()->image('a.png')->size(2049)], 'signature_file'],
    'huge dimensions' => [fn () => ['signature_file' => UploadedFile::fake()->image('a.png', 4097, 10)], 'signature_file'],
    'a damaged drawing' => [fn () => ['signature_data' => 'data:image/png;base64,bm90IGFuIGltYWdl'], 'signature_data'],
    'a huge drawing' => [fn () => ['signature_data' => drawn(4097, 10)], 'signature_data'],
    'a list' => [fn () => ['signature_data' => ['x']], 'signature_data'],
]);

it('offers a dropzone with a preview for the upload', function () {
    $this->withoutVite()->actingAs(uiUser())->get(route('app.profile'))
        ->assertSeeInOrder(['data-signature-dropzone', 'name="signature_file"', 'Drag and drop', 'data-signature-preview', 'aria-label="Remove selected file"'], false);
});

it('previews the picked and the saved signature in a modal', function () {
    $this->withoutVite()->actingAs(uiUser())->get(route('app.profile'))
        ->assertSeeInOrder(['data-signature-preview', 'aria-label="Preview selected file"', '<dialog data-signature-modal', 'aria-label="Close preview"'], false)
        ->assertDontSee('aria-label="Preview saved signature"', false);

    $this->actingAs(uiUser(null, ['signature' => 'signatures/a.png']))->get(route('app.profile'))
        ->assertSee('aria-label="Preview saved signature"', false);
});
