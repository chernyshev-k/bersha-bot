<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PatentsExport implements FromArray, WithHeadings
{
    protected $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function array(): array
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'ФИО',
            'Номер',
            'Дата регистрации',
            'Специализация',
            'Регион',
            'Форма осуществления профессиональной деятельности',
            'Адрес переписки',
            'Телефон',
            'Факс',
            'E-mail',
            'Страница в интернете',
            'Языки',
            'Название общественного объединения патентных поверенных',
            'Жалоба',
        ];
    }
}
