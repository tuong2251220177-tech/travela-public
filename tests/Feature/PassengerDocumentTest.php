<?php
namespace Tests\Feature;
use App\Services\GiayToHanhKhach;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
class PassengerDocumentTest extends TestCase
{
    public function test_document_numbers_preserve_leading_zeros_and_normalize_letters(): void
    {
        $this->assertSame('001234567890', GiayToHanhKhach::validate(['documentType'=>'cccd','documentNumber'=>'001234567890'])['documentNumber']);
        $this->assertSame('AB1234567', GiayToHanhKhach::validate(['documentType'=>'passport','documentNumber'=>'ab1234567'])['documentNumber']);
        $this->assertNull(GiayToHanhKhach::validate([])['documentNumber']);
    }
    public function test_invalid_or_incomplete_documents_are_rejected(): void
    {
        foreach ([['documentType'=>'cccd','documentNumber'=>'123'], ['documentType'=>'passport'], ['documentNumber'=>'AB1234567'], ['documentType'=>'other','documentNumber'=>'123456'], ['documentType'=>'passport','documentNumber'=>['bad']]] as $data) {
            try { GiayToHanhKhach::validate($data); $this->fail('Invalid document accepted'); }
            catch (ValidationException $e) { $this->assertNotEmpty($e->errors()); }
        }
    }
}
