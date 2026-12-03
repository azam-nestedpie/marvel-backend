<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds the eight official business departments and their services,
 * as defined in the Marvel Creative Tech Hub project assignment.
 * Safe to run repeatedly: records are matched on slug.
 */
class DepartmentSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, tagline: string, icon: string, services: list<string>}>
     */
    private const DEPARTMENTS = [
        [
            'name' => 'Artificial Intelligence & Automation',
            'tagline' => 'Intelligent solutions that work while you grow.',
            'icon' => 'cpu',
            'services' => ['AI Solutions', 'Chatbot Development', 'Intelligent Assistants', 'Business Automation', 'AI-Powered Applications'],
        ],
        [
            'name' => 'Web & Software Development',
            'tagline' => 'Websites, web apps and software built to perform.',
            'icon' => 'code',
            'services' => ['Corporate Websites', 'Business Websites', 'Web Applications', 'Custom Software', 'SaaS Platforms', 'Management Systems'],
        ],
        [
            'name' => 'Graphic Design & Branding',
            'tagline' => 'Brand identities people remember.',
            'icon' => 'palette',
            'services' => ['Logo Design', 'Brand Identity', 'Promotional Graphics', 'Corporate Branding', 'Advertising Creatives', 'Print Design'],
        ],
        [
            'name' => 'Digital Marketing & Advertising',
            'tagline' => 'Reach the right audience, with the right message.',
            'icon' => 'megaphone',
            'services' => ['Social Media Management', 'Content Creation', 'Digital Campaigns', 'Online Promotion', 'Brand Positioning'],
        ],
        [
            'name' => 'Financial Analysis & Business Solutions',
            'tagline' => 'Clarity in numbers, confidence in decisions.',
            'icon' => 'chart',
            'services' => ['Financial Reporting', 'Budgeting', 'Business Analysis', 'Financial Tracking', 'Business Management Systems'],
        ],
        [
            'name' => 'Project Writing & Documentation',
            'tagline' => 'Professional documents that open doors.',
            'icon' => 'document',
            'services' => ['Business Plans', 'Project Proposals', 'Grant Applications', 'Company Profiles', 'Research Documentation', 'Official Correspondence'],
        ],
        [
            'name' => 'Computer Training & Digital Academy',
            'tagline' => 'Practical digital skills for the modern world.',
            'icon' => 'academic-cap',
            'services' => ['Computer Appreciation', 'Microsoft Office', 'Internet Literacy', 'Graphic Design Training', 'AI Education', 'Digital Entrepreneurship', 'Small Business Management'],
        ],
        [
            'name' => 'Business Digitalisation & Custom Applications',
            'tagline' => 'Take your operations digital, your way.',
            'icon' => 'building',
            'services' => ['School Management Systems', 'Business Registration Platforms', 'Inventory Applications', 'Customer Management Systems', 'Customised Digital Solutions'],
        ],
    ];

    public function run(): void
    {
        foreach (self::DEPARTMENTS as $position => $data) {
            $department = Department::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'tagline' => $data['tagline'],
                    'icon' => $data['icon'],
                    'sort_order' => $position + 1,
                    'is_active' => true,
                ],
            );

            foreach ($data['services'] as $servicePosition => $serviceName) {
                $department->services()->updateOrCreate(
                    ['slug' => Str::slug($serviceName)],
                    [
                        'name' => $serviceName,
                        'sort_order' => $servicePosition + 1,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
