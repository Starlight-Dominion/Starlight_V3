<?php
declare(strict_types=1);

namespace sdo\Infrastructure;

use sdo\Exceptions\ValidationException;
use ReflectionClass;
use ReflectionProperty;
use ReflectionNamedType;

abstract class BaseDto
{
    /**
     * @throws ValidationException
     */
    public function __construct(array $data)
    {
        $validator = Validator::make($data, $this->rules());

        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }

        $this->hydrate($validator->validated());
    }

    /**
     * Define validation rules for the DTO.
     */
    abstract protected function rules(): array;

    /**
     * Automatically hydrate public properties from validated data.
     */
    protected function hydrate(array $data): void
    {
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties(ReflectionProperty::IS_PUBLIC);

        foreach ($properties as $property) {
            $name = $property->getName();
            if (array_key_exists($name, $data)) {
                $value = $data[$name];
                $type = $property->getType();
                if ($type instanceof ReflectionNamedType) {
                    $typeName = $type->getName();
                    if ($value !== null && $value !== '') {
                        if ($typeName === 'int') {
                            $value = (int)$value;
                        } elseif ($typeName === 'float') {
                            $value = (float)$value;
                        } elseif ($typeName === 'bool') {
                            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                        } elseif ($typeName === 'string') {
                            $value = (string)$value;
                        }
                    }
                }
                $property->setValue($this, $value);
            }
        }
    }
}
