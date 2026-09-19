    (function($) {
        $(document).ready(function() {
            // Search with highlight and clear button
            const searchInput = $('#importify-search');
            const clearSearchBtn = $('#importify-search-clear');
            
            function filterArticles() {
                const searchTerm = searchInput.val().toLowerCase();
                let visibleCount = 0;
                
                $('.importify-article-card').each(function() {
                    const $card = $(this);
                    const title = $card.find('.importify-article-title').text().toLowerCase();
                    const excerpt = $card.find('.importify-article-excerpt').text().toLowerCase();
                    const matches = title.includes(searchTerm) || excerpt.includes(searchTerm);
                    
                    if (searchTerm === '' || matches) {
                        $card.show().addClass('fade-in');
                        visibleCount++;
                    } else {
                        $card.hide();
                    }
                });
                
                // Show/hide no results message
                if (visibleCount === 0 && searchTerm !== '') {
                    if ($('#importify-no-results').length === 0) {
                        $('.importify-articles-grid').after('<div id="importify-no-results" class="text-center py-12 col-span-full"><i class="fas fa-search text-gray-300 text-5xl mb-3"></i><p class="text-gray-500 text-lg">No articles match "<strong>' + escapeHtml(searchTerm) + '</strong>"</p><p class="text-gray-400 text-sm">Try different keywords or browse categories</p></div>');
                    } else {
                        $('#importify-no-results').show().find('strong').text(escapeHtml(searchTerm));
                    }
                } else {
                    $('#importify-no-results').hide();
                }
            }
            
            function escapeHtml(str) {
                return str.replace(/[&<>]/g, function(m) {
                    if (m === '&') return '&amp;';
                    if (m === '<') return '&lt;';
                    if (m === '>') return '&gt;';
                    return m;
                });
            }
            
            searchInput.on('keyup', filterArticles);
            
            clearSearchBtn.on('click', function() {
                searchInput.val('').trigger('keyup').focus();
            });
            
            // Toggle clear button visibility
            searchInput.on('input', function() {
                if ($(this).val().length > 0) {
                    clearSearchBtn.removeClass('hidden');
                } else {
                    clearSearchBtn.addClass('hidden');
                }
            });
            
            // Category filter with active state animation
            $('.importify-category-btn').on('click', function() {
                const category = $(this).data('category');
                
                $('.importify-category-btn').removeClass('active bg-primary-600 text-white shadow-md').addClass('bg-white text-gray-700 hover:bg-gray-50');
                $(this).addClass('active bg-primary-600 text-white shadow-md');
                
                let visibleCards = 0;
                if (category === 'all') {
                    $('.importify-article-card').show().addClass('fade-in');
                    visibleCards = $('.importify-article-card').length;
                } else {
                    $('.importify-article-card').each(function() {
                        const articleCat = $(this).data('category');
                        if (articleCat === category) {
                            $(this).show().addClass('fade-in');
                            visibleCards++;
                        } else {
                            $(this).hide();
                        }
                    });
                }
                
                // Reset search input and clear no-results if needed
                if (searchInput.val() !== '') {
                    searchInput.val('');
                    clearSearchBtn.addClass('hidden');
                    filterArticles(); // re-run to show all in this category
                } else {
                    if (visibleCards === 0) {
                        if ($('#importify-no-results').length === 0) {
                            $('.importify-articles-grid').after('<div id="importify-no-results" class="text-center py-12 col-span-full"><i class="fas fa-folder-open text-gray-300 text-5xl mb-3"></i><p class="text-gray-500">No articles in this category yet</p></div>');
                        } else {
                            $('#importify-no-results').show().html('<i class="fas fa-folder-open text-gray-300 text-5xl mb-3"></i><p class="text-gray-500">No articles in this category yet</p>');
                        }
                    } else {
                        $('#importify-no-results').hide();
                    }
                }
            });
            
            // Feedback toast-style notification (better than alert)
            $('.importify-feedback-btn').on('click', function() {
                const feedbackType = $(this).data('feedback');
                const $toast = $('<div class="fixed bottom-5 right-5 bg-green-600 text-white px-5 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2 transition-all duration-300" style="animation: fadeInUp 0.3s ease;"><i class="fas fa-check-circle"></i><span>Thanks for your feedback on ' + feedbackType + '!</span></div>');
                $('body').append($toast);
                setTimeout(() => { $toast.fadeOut(300, function() { $(this).remove(); }); }, 2500);
            });
            
            // Smooth scroll for anchor links
            $('a[href^="#"]').on('click', function(e) {
                const target = $(this.getAttribute('href'));
                if (target.length) {
                    e.preventDefault();
                    $('html, body').stop().animate({ scrollTop: target.offset().top - 80 }, 600);
                }
            });
            
            // Optional: dynamic stats or live chat simulation
            console.log('Help center ready — modern UI with Tailwind + Font Awesome');
        });
    })(jQuery);