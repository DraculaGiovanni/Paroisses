<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FrenchValidationMessagesTest extends TestCase
{
    public function test_required_validation_error_is_displayed_in_french(): void
    {
        $validator = Validator::make([], ['nom' => 'required']);

        $this->assertSame('Le champ nom est obligatoire.', $validator->errors()->first('nom'));
    }
}
