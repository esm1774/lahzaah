<?php /** @var string $pageTitle */ ?>
<section class="min-h-[60vh] flex items-center justify-center bg-white px-4">
    <div class="text-center max-w-md">
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-3xl mx-auto mb-6">
            <i class="fa-solid fa-hourglass-half"></i>
        </div>
        <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 mb-3">محاولات كثيرة جدًا</h1>
        <p class="text-gray-500 leading-8 mb-8">
            تم إرسال عدد كبير من الطلبات في وقت قصير — انتظر دقيقة واحدة ثم أعد فتح الصفحة.
        </p>
        <a href="<?= url('/') ?>"
           class="inline-flex items-center gap-2 px-8 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold transition">
            <i class="fa-solid fa-house"></i>
            العودة للرئيسية
        </a>
    </div>
</section>
