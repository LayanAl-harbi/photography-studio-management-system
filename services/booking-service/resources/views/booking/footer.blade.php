<footer class="border-top border-2 px-4 py-5 text-center" style="background:#c9def6;border-color:#583522!important">
  <a class="text-decoration-none d-inline-block" href="{{ session()->has('auth_token') ? route('booking.continue.home') : rtrim((string) config('services.payment_service.url'), '/') . '/' }}">
    <span class="d-block" style="font:italic 30px/1 'Playfair Display',Georgia,serif;color:#583522">Atelier Frame</span>
    <span class="d-block fw-semibold text-uppercase mt-2" style="font-size:9px;letter-spacing:3px;color:#463a35">PHOTOGRAPHY STUDIO</span>
  </a>
  <p class="mt-3 mb-1" style="color:#34241e">{{ app()->isLocale('ar') ? 'لمسة من السحر في كل صورة.' : 'A little bit of magic in every frame.' }}</p>
  <div class="small" style="color:#6b5a4e">Photography Studio Management System</div>
</footer>
