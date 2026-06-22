<?php

declare(strict_types=1);

namespace sdo\Dto\Combat;

use sdo\Infrastructure\BaseDto;
use sdo\Exceptions\ValidationException;

class TrainingRequest extends BaseDto
{
    public array $units = [];
    public ?string $unit_type = null;
    public ?int $quantity = null;

    protected function rules(): array
    {
        return [
            'units' => '',
            'unit_type' => '',
            'quantity' => ''
        ];
    }

    protected function hydrate(array $data): void
    {
        parent::hydrate($data);

        // Normalize single-unit request payload to the new array structure for backwards compatibility
        if (isset($data['unit_type']) && isset($data['quantity'])) {
            $this->unit_type = (string)$data['unit_type'];
            $this->quantity = (int)$data['quantity'];
            $this->units = [$this->unit_type => $this->quantity];
        }

        if (!isset($this->units) || !is_array($this->units)) {
            throw new ValidationException(['units' => ['Units or unit_type and quantity are required.']]);
        }

        $errors = [];
        $castUnits = [];
        foreach ($this->units as $slug => $qty) {
            if ($qty === null || $qty === '' || $qty === 0 || $qty === '0') {
                continue;
            }

            if (!is_numeric($qty)) {
                $errors['units'][] = "Quantity for unit '{$slug}' must be a number.";
                continue;
            }

            $qtyInt = (int)$qty;
            if ($qtyInt < 0) {
                $errors['units'][] = "Quantity for unit '{$slug}' cannot be negative.";
                continue;
            }

            if ($qtyInt > 0) {
                $castUnits[(string)$slug] = $qtyInt;
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $this->units = $castUnits;
    }
}
