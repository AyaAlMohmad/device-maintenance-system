<?php

namespace Database\Seeders;

use App\Models\FaultType;
use Illuminate\Database\Seeder;

class FaultTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faultTypes = [
            'عطل في الشاشة' => 'الشاشة لا تعمل أو تعرض صورة مشوّهة.',
            'عطل في لوحة المفاتيح أو الفأرة' => 'أحد أجهزة الإدخال لا يستجيب.',
            'عطل في التغذية الكهربائية' => 'الجهاز لا يقلع أو ينطفئ فجأة.',
            'عطل في القرص الصلب' => 'أخطاء في القراءة والكتابة أو فقدان بيانات.',
            'عطل في الذاكرة' => 'توقف متكرر أو شاشة زرقاء.',
            'مشكلة في نظام التشغيل' => 'النظام لا يقلع أو يحتاج إلى إعادة تنصيب.',
            'مشكلة في البرمجيات' => 'برنامج لا يعمل أو يحتاج إلى تنصيب أو تحديث.',
            'مشكلة في الشبكة' => 'لا يوجد اتصال بالشبكة أو الإنترنت.',
            'فيروسات وبرمجيات خبيثة' => 'إصابة الجهاز ببرمجيات ضارة.',
            'أخرى' => null,
        ];

        foreach ($faultTypes as $name => $description) {
            FaultType::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
