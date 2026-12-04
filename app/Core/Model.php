<?php

declare(strict_types=1);

namespace App\Core;

abstract class Model
{
    
    public function fromArray(array $data): static
    {
        foreach ($data as $key => $value) {
            if (!property_exists($this, $key)) {
                throw new \InvalidArgumentException(
                    "Coluna desconhecida na entidade " . static::class . ": {$key}"
                );
            }

            $this->$key = $value;
        }

        return $this;
    }

    
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}