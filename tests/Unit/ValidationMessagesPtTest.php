<?php

namespace Tests\Unit;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** Mensagens pt de validação: o `max` de arrays é neutro; só as fotos das retomas falam em ficheiros. */
class ValidationMessagesPtTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('pt');
    }

    public function test_generic_array_max_message_does_not_mention_files(): void
    {
        $v = Validator::make(['fields' => range(1, 101)], ['fields' => 'array|max:100']);

        $msg = $v->errors()->first('fields');
        $this->assertStringNotContainsString('ficheiros', $msg);
        $this->assertSame('O campo fields pode ter no máximo 100 elementos.', $msg);
    }

    public function test_public_photo_array_max_still_says_files(): void
    {
        // Regras copiadas de ImportController::validate() para as fotos da retoma.
        $rules = [
            'retoma_photos' => 'nullable|array|max:10',
            'retoma_photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
        $files = array_map(fn ($i) => UploadedFile::fake()->image("f$i.jpg"), range(1, 11));

        $errors = Validator::make(['retoma_photos' => $files], $rules)->errors();

        $this->assertSame('Pode enviar no máximo 10 ficheiros.', $errors->first('retoma_photos'));
    }

    public function test_public_photo_file_size_message_is_unchanged(): void
    {
        $rules = ['retoma_photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120'];
        $big = UploadedFile::fake()->image('g.jpg')->size(6000);

        $errors = Validator::make(['retoma_photos' => [$big]], $rules)->errors();

        $this->assertSame('Cada ficheiro pode ter no máximo 5120 KB.', $errors->first('retoma_photos.0'));
    }
}
