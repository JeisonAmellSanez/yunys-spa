<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['Uñas', 'Poli gel barrido', 70000],
            ['Uñas', 'Extensión + poli gel', 90000],
            ['Uñas', 'Semipermanente manos o pies', 40000],
            ['Uñas', 'Soft gel', 70000],
            ['Uñas', 'Base Rubber manos o pies', 50000],
            ['Uñas', 'Tradicional manos o pies', 18000],
            ['Uñas', 'Tradicional combo', 30000],
            ['Peluquería', 'Blower / planchado (desde)', 15000],
            ['Peluquería', 'Corte (desde)', 15000],
            ['Peluquería', 'Lavado con tratamiento', 10000],
            ['Peluquería', 'Tinte', 20000],
            ['Peluquería', 'Hidratación (desde)', 35000],
            ['Peluquería', 'Repolarización (desde)', 30000],
            ['Peluquería', 'Definición de rizo', 50000],
            ['Peluquería', 'Social (desde)', 40000],
            ['Peluquería', 'Infantil (desde)', 25000],
            ['Peluquería', 'Rayitos / mechas / aminoácidos / keratina (desde)', 150000],
            ['Cejas y pestañas', 'Lifting', 70000],
            ['Cejas y pestañas', 'Laminado + diseño', 40000],
            ['Cejas y pestañas', 'Sombreado', 20000],
            ['Cejas y pestañas', 'Diseño', 12000],
            ['Cejas y pestañas', 'Micropigmentación (microblading o efecto polvo)', 250000],
            ['Labios', 'Neutralización (desde)', 100000],
            ['Labios', 'Micropigmentación', 250000],
            ['Facial', 'Básica', 80000],
            ['Facial', 'Stop acné / profunda', 100000],
            ['Facial', 'Microdermo', 100000],
            ['Facial', 'Hidratación + fototerapia', 120000],
            ['Facial', 'Peeling químico', 140000],
            ['Facial', 'Con Tensamax', 150000],
            ['Facial', 'Microneedling', 180000],
            ['Facial', 'Hollywood Peel / PDRN / Pink Glow', 200000],
            ['Facial', 'Toxina botulínica 50U', 600000],
            ['Depilación cera', 'Cejas', 12000],
            ['Depilación cera', 'Bozo / mejillas', 8000],
            ['Depilación cera', 'Axilas', 12000],
            ['Depilación cera', 'Bikini parcial', 16000],
            ['Depilación cera', 'Bikini completo', 32000],
            ['Depilación cera', 'Media pierna', 20000],
            ['Depilación cera', 'Pierna completa', 35000],
            ['Depilación cera', 'Abdomen / dedos', 10000],
            ['Láser diodo', 'Bozo / mejillas / barbilla / dedos', 30000],
            ['Láser diodo', 'Axilas', 60000],
            ['Láser diodo', 'Media piernas', 70000],
            ['Láser diodo', 'Piernas completas / bikini', 90000],
            ['Corporal', 'Reductor / moldeador / glúteos con aparatología', 70000],
            ['Corporal', 'Reductor + quemador', 80000],
            ['Corporal', 'Glúteos + Vit C', 80000],
            ['Corporal', 'Glúteos + peptonas', 95000],
            ['Corporal', 'Vit C localizada', 40000],
            ['Corporal', 'Despigmentación íntima', 70000],
            ['Corporal', 'DLM post operatorio (desde)', 80000],
            ['Corporal', 'DLM + Tensamax lipopapada', 70000],
            ['Corporal', 'Relajante espalda y cuello', 60000],
            ['Corporal', 'Full body (aroma + musicoterapia + piedras)', 90000],
            ['Maquillaje', 'Social (desde)', 80000],
        ];

        foreach ($services as [$category, $name, $price]) {
            Service::query()->firstOrCreate(
                ['category' => $category, 'name' => $name],
                ['price' => $price, 'active' => true],
            );
        }
    }
}
