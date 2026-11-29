<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: บังคับใช้ HTTPS อัตโนมัติเมื่อเข้าใช้งานผ่าน Cloudflare หรือ SSL Proxy
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: ทำงานตอนเริ่มต้นบูตแอปพลิเคชัน ก่อนเริ่มประมวลผล Route และ View
        | • การทำงาน: หากมี Header X-Forwarded-Proto = https หรือเข้าผ่าน Tunnel จะบังคับให้
        |             url(), route(), asset(), และ form action ทุกตัวเรนเดอร์เป็น https://
        |             (ป้องกันปัญหา Mixed Content ถูกเบราว์เซอร์บล็อกบนมือถือ/iPad)
        |             แต่หากรันบน localhost:8000 ธรรมดา จะยังคงเป็น http:// เหมือนเดิม
        | • ทำงานต่อ: ส่งผลต่อการสร้างลิงก์ทั้งหมดใน View และการ Submit ฟอร์ม
        */
        if (request()->header('X-Forwarded-Proto') === 'https' || str_contains(request()->url(), 'trycloudflare.com')) {
            URL::forceScheme('https');
        }
    }
}
