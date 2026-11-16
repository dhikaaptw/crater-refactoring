<?php

namespace Crater\Services;

use Crater\Models\CompanySetting;
use Crater\Models\Customer;

/**
 * SerialNumberFormatter
 * @package Crater\Services;
 */

class SerialNumberFormatter
{
    public const VALID_PLACEHOLDERS = ['CUSTOMER_SERIES', 'SEQUENCE', 'DATE_FORMAT', 'SERIES', 'RANDOM_SEQUENCE', 'DELIMITER', 'CUSTOMER_SEQUENCE'];

    // R2
    private const DEFAULT_SEQUENCE_LENGTH = 6;

    private const DEFAULT_DATE_FORMAT = 'Y';

    private const DEFAULT_CUSTOMER_PREFIX = 'CST';

    private $model;

    // R1
    private $modelObject;

    private $customer;

    private $company;

    /**
     * @var string
     */
    public $nextSequenceNumber;

    /**
     * @var string
     */
    public $nextCustomerSequenceNumber;

    /**
     * @param $model
     * @return $this
     */
    public function setModel($model)
    {
        $this->model = $model;

        return $this;
    }

    public function setModelObject($id = null)
    {
        $this->modelObject = $this->model::find($id);

        if ($this->modelObject && $this->modelObject->sequence_number) {
            $this->nextSequenceNumber = $this->modelObject->sequence_number;
        }

        if (isset($this->modelObject) && isset($this->modelObject->customer_sequence_number) && isset($this->customer) && $this->modelObject->customer_id == $this->customer->id) {
            $this->nextCustomerSequenceNumber = $this->modelObject->customer_sequence_number;
        }

        return $this;
    }

    /**
     * @param $company
     * @return $this
     */
    public function setCompany($company)
    {
        $this->company = $company;

        return $this;
    }

    /**
     * @param $customer
     * @return $this
     */
    public function setCustomer($customer = null)
    {
        $this->customer = Customer::find($customer);

        return $this;
    }

    /**
     * @return string
     */
    public function getNextNumber($data = null)
    {
        $modelName = strtolower(class_basename($this->model));
        $settingKey = $modelName.'_number_format';
        $companyId = $this->company;

        if (request()->has('format')) {
            $format = request()->format;
        } else {
            $format = CompanySetting::getSetting(
                $settingKey,
                $companyId
            );
        }
        $this->setNextNumbers();

        $serialNumber = $this->generateSerialNumber(
            $format
        );

        return $serialNumber;
    }

    // R3
    public function setNextNumbers()
    {
        if (! $this->nextSequenceNumber) {
            $this->setNextSequenceNumber();
        }

        if (! $this->nextCustomerSequenceNumber) {
            $this->setNextCustomerSequenceNumber();
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function setNextSequenceNumber()
    {
        $companyId = $this->company;

        $last = $this->model::orderBy('sequence_number', 'desc')
            ->where('company_id', $companyId)
            ->where('sequence_number', '<>', null)
            ->take(1)
            ->first();

        $this->nextSequenceNumber = ($last) ? $last->sequence_number + 1 : 1;

        return $this;
    }

    /**
     * @return self
     */
    public function setNextCustomerSequenceNumber()
    {
        $customer_id = ($this->customer) ? $this->customer->id : 1;

        $last = $this->model::orderBy('customer_sequence_number', 'desc')
            ->where('company_id', $this->company)
            ->where('customer_id', $customer_id)
            ->where('customer_sequence_number', '<>', null)
            ->take(1)
            ->first();

        $this->nextCustomerSequenceNumber = ($last) ? $last->customer_sequence_number + 1 : 1;

        return $this;
    }

    // R4
    public static function getPlaceholders(string $format)
    {
        $regex = "/{{([A-Z_]{1,})(?::)?([a-zA-Z0-9_]{1,6}|.{1})?}}/";
        preg_match_all($regex, $format, $matches, PREG_SET_ORDER);
        $placeholders = collect();

        foreach ($matches as $match) {
            if (in_array($match[1], self::VALID_PLACEHOLDERS)) {
                $placeholders->push([
                    'name' => $match[1],
                    'value' => $match[2] ?? '',
                ]);
            }
        }

        return $placeholders;
    }

    /**
     * @return string
     */
    // R5
    private function generateSerialNumber(string $format)
    {
        $serialNumber = '';

        foreach (self::getPlaceholders($format) as $placeholder) {
            $serialNumber .= $this->formatPlaceholder($placeholder['name'], $placeholder['value']);
        }

        return $serialNumber;
    }

    // R5
    private function formatPlaceholder(string $name, string $value): string
    {
        switch ($name) {
            case 'SEQUENCE':
                return $this->padSequence($this->nextSequenceNumber, $value ?: self::DEFAULT_SEQUENCE_LENGTH);

            case 'DATE_FORMAT':
                return date($value ?: self::DEFAULT_DATE_FORMAT);

            case 'RANDOM_SEQUENCE':
                return $this->randomSequence($value ?: self::DEFAULT_SEQUENCE_LENGTH);

            case 'CUSTOMER_SERIES':
                // R7
                return $this->customer->prefix ?? self::DEFAULT_CUSTOMER_PREFIX;

            case 'CUSTOMER_SEQUENCE':
                return $this->padSequence($this->nextCustomerSequenceNumber, $value);

            default:
                return $value;
        }
    }

    // R6
    private function padSequence($sequence, $length): string
    {
        return str_pad($sequence, $length, '0', STR_PAD_LEFT);
    }

    // R6
    private function randomSequence($length): string
    {
        return substr(bin2hex(random_bytes($length)), 0, $length);
    }
}
