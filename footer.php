</main> <!-- Закрытие контейнера из header -->

<footer class="mt-5 py-5 border-top border-secondary bg-black">
    <div class="container">
        <div class="row g-4">
            <!-- О компании -->
            <div class="col-lg-4">
                <h5 class="text-white fw-bold text-uppercase ls-wide mb-4">QuickKey</h5>
                <p class="text-muted small pe-lg-5" style="line-height: 1.8;">
                    Ваш надежный проводник в мире цифровых развлечений. 
                    Только лицензионные ключи с мгновенной доставкой. 
                    Работаем для геймеров с 2026 года.
                </p>
                <div class="d-flex gap-3 mt-4">
                    <a href="#" class="text-secondary hover-white"><i class="fab fa-vk fa-lg"></i></a>
                    <a href="#" class="text-secondary hover-white"><i class="fab fa-telegram fa-lg"></i></a>
                    <a href="#" class="text-secondary hover-white"><i class="fab fa-discord fa-lg"></i></a>
                </div>
            </div>

            <!-- Навигация -->
            <div class="col-6 col-lg-2">
                <h6 class="text-white text-uppercase ls-wide mb-4">Магазин</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php" class="text-muted text-decoration-none small hover-white">Каталог</a></li>
                    <li class="mb-2"><a href="#" class="text-muted text-decoration-none small hover-white">Новинки</a></li>
                    <li class="mb-2"><a href="#" class="text-muted text-decoration-none small hover-white">Скидки</a></li>
                </ul>
            </div>

            <!-- Поддержка -->
            <div class="col-6 col-lg-2">
                <h6 class="text-white text-uppercase ls-wide mb-4">Помощь</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#" class="text-muted text-decoration-none small hover-white">Как купить</a></li>
                    <li class="mb-2"><a href="#" class="text-muted text-decoration-none small hover-white">Гарантии</a></li>
                    <li class="mb-2"><a href="#" class="text-muted text-decoration-none small hover-white">Контакты</a></li>
                </ul>
            </div>

            <!-- Методы оплаты -->
            <div class="col-lg-4 text-lg-end">
                <h6 class="text-white text-uppercase ls-wide mb-4">Принимаем к оплате</h6>
                <div class="d-flex flex-wrap justify-content-lg-end gap-3 opacity-50">
                    <i class="fab fa-cc-visa fa-2x"></i>
                    <i class="fab fa-cc-mastercard fa-2x"></i>
                    <i class="fab fa-bitcoin fa-2x"></i>
                    <i class="fas fa-wallet fa-2x"></i>
                </div>
                <div class="mt-4">
                    <small class="text-muted">&copy; <?= date('Y') ?> QuickKey Shop. Все права защищены.</small>
                </div>
            </div>
        </div>
    </div>
</footer>

<style>
.hover-white:hover { color: #fff !important; transition: 0.2s; }
.text-accent { color: #3b82f6; }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
  // Проверяем, загрузилась ли библиотека, и запускаем её
  document.addEventListener('DOMContentLoaded', function() {
      if (typeof AOS !== 'undefined') {
          AOS.init({
              duration: 800, // Скорость анимации в миллисекундах
              once: true     // Анимация проигрывается только один раз при скролле
          });
      }
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<script>
    // Инициализация Fancybox
    Fancybox.bind('[data-fancybox="gallery"]', {
        // Темная тема и скрытие элементов интерфейса
        compact: false,
        idle: false,
        animated: true,
        showClass: "f-fadeInUp",
        hideClass: "f-fadeOutDown",
        Images: { zoom: false },
    });
</script>

</body>
</html>