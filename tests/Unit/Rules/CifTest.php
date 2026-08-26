<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Pristavu\Anaf\Rules\Cif;

it('passes for valid cifs', function (int|string $cif): void {
    expect(Validator::make(['cif' => $cif], ['cif' => [new Cif()]])->passes())->toBeTrue();
})->with([29930516, '29930516', 'RO29930516', 'ro 29930516']);

it('fails for invalid cifs', function (mixed $cif): void {
    $validator = Validator::make(['cif' => $cif], ['cif' => [new Cif()]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('cif'))->toBe('The cif must be a valid CIF.');
})->with([12, '29930517', 'abc', [1], 1.5]);
