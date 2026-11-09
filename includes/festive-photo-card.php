<?php /* Shared photo card for homepage and festive trip explorer. */ ?>
<article class="home-festive-card<?php echo !empty($photoFilterData) ? ' cny-card' : ''; ?>"<?php echo $photoFilterData ?? ''; ?>>
    <a class="home-festive-card__link" href="<?php echo cny_url($trip['url'], $photoPrefix ?? ''); ?>">
        <img class="home-festive-card__photo" src="<?php echo cny_img($trip['img'], $photoPrefix ?? ''); ?>" alt="<?php echo htmlspecialchars($trip['alt'], ENT_QUOTES); ?>" loading="lazy" decoding="async">
        
        <div class="home-festive-card__top">
            <span class="home-festive-card__badge home-festive-card__badge--<?php echo !empty($trip['newyear']) ? 'newyear' : 'christmas'; ?>">
                <?php cny_i(!empty($trip['newyear']) ? 'fireworks' : 'tree'); ?>
                <span><?php echo !empty($trip['newyear']) ? 'New Year' : 'Christmas'; ?></span>
            </span>
            <span class="home-festive-card__ornament home-festive-card__ornament--<?php echo !empty($trip['newyear']) ? 'newyear' : 'christmas'; ?>" aria-hidden="true">
                <?php if (!empty($trip['newyear'])): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l2.4 6.6L21 11l-6.6 2.4L12 20l-2.4-6.6L3 11l6.6-2.4L12 2Z"/></svg>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20M5 5l14 14M5 19L19 5"/></svg>
                <?php endif; ?>
            </span>
        </div>

        <div class="home-festive-card__content">
            <h3 class="home-festive-card__title"><?php echo htmlspecialchars($trip['title']); ?></h3>
            <div class="home-festive-card__meta">
                <?php if (!empty($trip['duration'])): ?>
                    <span class="home-festive-card__meta-item">
                        <?php cny_i('clock'); ?>
                        <span><?php echo htmlspecialchars($trip['duration']); ?></span>
                    </span>
                <?php endif; ?>
                <?php if (!empty($trip['dates'])): ?>
                    <span class="home-festive-card__meta-item">
                        <?php cny_i('calendar'); ?>
                        <span><?php echo htmlspecialchars($trip['dates']); ?></span>
                    </span>
                <?php endif; ?>
            </div>
            <?php if (!empty($trip['exLabel'])): ?>
                <p class="home-festive-card__departure">
                    <svg class="home-festive-card__dep-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
                    <span><?php echo htmlspecialchars($trip['exLabel']); ?></span>
                </p>
            <?php endif; ?>
            <div class="home-festive-card__bottom">
                <div class="home-festive-card__price">
                    <small><?php echo ($trip['price'] ?? '') === 'Enquire' ? 'Trip details' : 'From / person'; ?></small>
                    <strong><?php echo htmlspecialchars($trip['price'] ?? ''); ?></strong>
                </div>
                <span class="home-festive-card__button">
                    <span>View Trip</span>
                    <svg class="home-festive-card__btn-arrow" width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 8h10M9 4l4 4-4 4"/>
                    </svg>
                </span>
            </div>
        </div>
    </a>
</article>
