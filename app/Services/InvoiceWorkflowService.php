<?php

namespace Crater\Services;

use Crater\Models\Invoice;
use Crater\Models\CompanySetting;
use Crater\Models\ExchangeRateLog;
use Vinkla\Hashids\Facades\Hashids;

class InvoiceWorkflowService
{
    // RE1: satu transaksi untuk invoice, item, pajak, log kurs, dan custom field.
    public function create($request)
    {
        return (new Invoice())->getConnection()->transaction(function () use ($request) {
            $data = $request->getInvoicePayload();

            if ($request->has('invoiceSend')) {
                $data['status'] = Invoice::STATUS_SENT;
            }

            $invoice = Invoice::create($data);

            $serial = (new SerialNumberFormatter())
                ->setModel($invoice)
                ->setCompany($invoice->company_id)
                ->setCustomer($invoice->customer_id)
                ->setNextNumbers();

            $invoice->sequence_number = $serial->nextSequenceNumber;
            $invoice->customer_sequence_number = $serial->nextCustomerSequenceNumber;
            $invoice->unique_hash = Hashids::connection(Invoice::class)->encode($invoice->id);
            $invoice->save();

            Invoice::createItems($invoice, $request->items);

            $company_currency = CompanySetting::getSetting('currency', $request->header('company'));

            if ((string)$data['currency_id'] !== $company_currency) {
                ExchangeRateLog::addExchangeRateLog($invoice);
            }

            if ($request->has('taxes') && (! empty($request->taxes))) {
                Invoice::createTaxes($invoice, $request->taxes);
            }

            if ($request->customFields) {
                $invoice->addCustomFields($request->customFields);
            }

            $invoice = Invoice::with([
                'items',
                'items.fields',
                'items.fields.customField',
                'customer',
                'taxes'
            ])
                ->find($invoice->id);

            return $invoice;
        });
    }

    // RE2: baca kondisi terbaru dan kunci baris sampai transaksi selesai.
    public function update(Invoice $invoice, $request)
    {
        return $invoice->getConnection()->transaction(function () use ($invoice, $request) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            // RE3: periksa aturan bisnis sebelum melakukan perubahan data.
            $error = $this->validateUpdate($invoice, $request);
            if ($error !== null) {
                return $error;
            }

            $serial = (new SerialNumberFormatter())
                ->setModel($invoice)
                ->setCompany($invoice->company_id)
                ->setCustomer($request->customer_id)
                ->setModelObject($invoice->id)
                ->setNextNumbers();

            $data = $request->getInvoicePayload();
            $oldTotal = $invoice->total;

            if ($oldTotal != $request->total) {
                $oldTotal = (int) round($request->total) - (int) $oldTotal;
            } else {
                $oldTotal = 0;
            }

            $data['due_amount'] = ($invoice->due_amount + $oldTotal);
            $data['base_due_amount'] = $data['due_amount'] * $data['exchange_rate'];
            $data['customer_sequence_number'] = $serial->nextCustomerSequenceNumber;

            $invoice->changeInvoiceStatus($data['due_amount']);

            $invoice->update($data);

            $company_currency = CompanySetting::getSetting('currency', $request->header('company'));

            if ((string)$data['currency_id'] !== $company_currency) {
                ExchangeRateLog::addExchangeRateLog($invoice);
            }

            $invoice->items->map(function ($item) {
                $fields = $item->fields()->get();

                $fields->map(function ($field) {
                    $field->delete();
                });
            });

            $invoice->items()->delete();
            $invoice->taxes()->delete();

            Invoice::createItems($invoice, $request->items);

            if ($request->has('taxes') && (! empty($request->taxes))) {
                Invoice::createTaxes($invoice, $request->taxes);
            }

            if ($request->customFields) {
                $invoice->updateCustomFields($request->customFields);
            }

            $invoice = Invoice::with([
                'items',
                'items.fields',
                'items.fields.customField',
                'customer',
                'taxes'
            ])
                ->find($invoice->id);

            return $invoice;
        });
    }

    private function validateUpdate(Invoice $invoice, $request): ?string
    {
        $total_paid_amount = $invoice->total - $invoice->due_amount;

        if ($total_paid_amount > 0 && $invoice->customer_id !== $request->customer_id) {
            return 'customer_cannot_be_changed_after_payment_is_added';
        }

        if ($request->total < $total_paid_amount) {
            return 'total_invoice_amount_must_be_more_than_paid_amount';
        }

        return null;
    }
}
