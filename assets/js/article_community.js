$(function () {
    const $community = $('#article-community');
    if ($community.length === 0) {
        return;
    }

    const idArt = Number($community.data('id-art')) || 0;
    const csrfToken = String($community.data('csrf-token') || '');
    const isLoggedIn = String($community.data('logged-in')) === '1';

    const $reviewsList = $('#reviews-list');
    const $reviewsSort = $('#reviews-sort');
    const $reviewForm = $('#review-form');
    const $toggleReviewBtn = $('#toggle-review-form-btn');
    const $cancelReviewBtn = $('#cancel-review-form-btn');
    const $reviewFeedback = $('#review-feedback');
    const $reviewsListFeedback = $('#reviews-list-feedback');
    const $reviewNoteInput = $('#review-note');
    const $starPickBtns = $('.star-pick-btn');

    const $questionsList = $('#questions-list');
    const $questionForm = $('#question-form');
    const $toggleQuestionBtn = $('#toggle-question-form-btn');
    const $cancelQuestionBtn = $('#cancel-question-form-btn');
    const $questionFeedback = $('#question-feedback');
    const $qaListFeedback = $('#qa-list-feedback');
    const $qaSearchInput = $('#qa-search-input');
    const $qaSearchClear = $('#qa-search-clear');

    let qaSearchTimer = null;

    function buildStarsText(note) {
        const rounded = Math.max(0, Math.min(5, Math.round(Number(note) || 0)));
        let stars = '';
        for (let i = 1; i <= 5; i++) {
            stars += i <= rounded ? '★' : '☆';
        }
        return stars;
    }

    function showFeedback($el, message, isError) {
        $el.removeClass('is-error is-success')
            .addClass(isError ? 'is-error' : 'is-success')
            .text(message);
    }

    function clearFeedback($el) {
        $el.removeClass('is-error is-success').empty();
    }

    function getCurrentQaFilter() {
        return $('input[name="qa_filter"]:checked').val() || 'all';
    }

    function getCurrentQaSearch() {
        return $.trim($qaSearchInput.val() || '');
    }

    // ---- Étoiles interactives du formulaire d'avis ----
    function paintStarPicker(value) {
        $starPickBtns.each(function () {
            const btnVal = Number($(this).data('value'));
            $(this).toggleClass('is-selected', btnVal <= value);
        });
    }

    $starPickBtns.on('mouseenter', function () {
        paintStarPicker(Number($(this).data('value')));
    });

    $('.star-picker').on('mouseleave', function () {
        paintStarPicker(Number($reviewNoteInput.val()) || 0);
    });

    $starPickBtns.on('click', function () {
        const val = Number($(this).data('value'));
        $reviewNoteInput.val(val);
        paintStarPicker(val);
    });

    // ---- Ouverture / fermeture formulaire d'avis ----
    $toggleReviewBtn.on('click', function () {
        $reviewForm.toggleClass('is-hidden');
        clearFeedback($reviewFeedback);
    });

    $cancelReviewBtn.on('click', function () {
        $reviewForm.addClass('is-hidden');
        clearFeedback($reviewFeedback);
    });

    // ---- Mise à jour des statistiques de notes ----
    function updateRatingStatsUI(stats) {
        if (!stats) return;
        const total = Number(stats.total) || 0;
        const average = Number(stats.average) || 0;
        const avgFormatted = total > 0 ? average.toFixed(1).replace('.', ',') : '—';
        const stars = total > 0 ? buildStarsText(average) : buildStarsText(0);

        $('#rating-average-value').text(avgFormatted);
        $('#rating-average-stars').text(stars);
        $('#rating-total-count').text(total + (total > 1 ? ' avis publiés' : ' avis publié'));

        const $topRating = $('#product-top-rating').empty();
        if (total > 0) {
            $topRating.append($('<span>').addClass('stars-display').text(stars));
            $topRating.append(' ');
            $topRating.append($('<span>').text(avgFormatted + ' / 5 (' + total + ' avis)'));
        } else {
            $topRating.append($('<span>').addClass('card-rating-empty').text("Pas encore d'avis"));
        }

        if (stats.distribution) {
            [5, 4, 3, 2, 1].forEach(function (star) {
                const entry = stats.distribution[star] || { count: 0, percent: 0 };
                const $row = $('.rating-bar-row[data-star="' + star + '"]');
                $row.find('.rating-bar-fill').css('width', (Number(entry.percent) || 0) + '%');
                $row.find('.rating-bar-count').text(Number(entry.count) || 0);
            });
        }
    }

    // ---- Rendu sécurisé (anti-XSS via .text()) de la liste des commentaires ----
    function renderCommentsList(comments) {
        $reviewsList.empty();

        if (!comments || comments.length === 0) {
            $reviewsList.append(
                $('<p>').addClass('community-empty').text('Aucun commentaire pour ce produit pour le moment.')
            );
            return;
        }

        comments.forEach(function (c) {
            const $article = $('<article>')
                .addClass('review-item')
                .attr('data-comment-id', c.id_commentaire);

            const $top = $('<div>').addClass('review-item-top');
            const $starsAndTitle = $('<div>').addClass('review-stars-and-title');

            $starsAndTitle.append(
                $('<span>')
                    .addClass('stars-display')
                    .attr('aria-label', c.note + ' sur 5')
                    .text(buildStarsText(c.note))
            );

            if (c.titre) {
                $starsAndTitle.append($('<strong>').addClass('review-title').text(c.titre));
            }

            $starsAndTitle.append($('<span>').addClass('verified-badge').text('✔ Achat vérifié'));
            $top.append($starsAndTitle);

            if (c.is_mine) {
                $top.append(
                    $('<button>')
                        .attr('type', 'button')
                        .addClass('btn-delete-msg review-delete-btn')
                        .attr('data-comment-id', c.id_commentaire)
                        .text('Supprimer')
                );
            }

            const $body = $('<p>').addClass('review-body').text(c.commentaire);

            const $footer = $('<div>').addClass('review-footer');
            const $meta = $('<span>').addClass('review-meta');
            $meta.append('Publié par ');
            $meta.append($('<strong>').text(c.author));
            $meta.append(' le ' + c.date_soumission);

            const $likeBox = $('<div>').addClass('review-like-box');
            $likeBox.append($('<span>').text('Cet avis est-il utile ?'));

            const $likeBtn = $('<button>')
                .attr('type', 'button')
                .addClass('btn-like-review' + (c.liked_by_me ? ' is-liked' : ''))
                .attr('data-comment-id', c.id_commentaire);
            $likeBtn.append('👍 Utile (');
            $likeBtn.append($('<span>').addClass('like-count').text(c.likes_count));
            $likeBtn.append(')');

            $likeBox.append($likeBtn);
            $footer.append($meta, $likeBox);

            $article.append($top, $body, $footer);
            $reviewsList.append($article);
        });
    }

    // ---- Soumission d'un nouveau commentaire ----
    $reviewForm.on('submit', function (e) {
        e.preventDefault();
        clearFeedback($reviewFeedback);

        const note = Number($reviewNoteInput.val()) || 0;
        const titre = $.trim($('#review-title').val() || '');
        const commentaire = $.trim($('#review-comment').val() || '');

        if (note < 1 || note > 5) {
            showFeedback($reviewFeedback, 'Veuillez sélectionner une note entre 1 et 5 étoiles.', true);
            return;
        }
        if (commentaire === '') {
            showFeedback($reviewFeedback, 'Le commentaire ne peut pas être vide.', true);
            return;
        }

        $.ajax({
            url: 'includes/php/api_commentaires.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'add',
                csrf_token: csrfToken,
                id_art: idArt,
                note: note,
                titre: titre,
                commentaire: commentaire,
                sort: $reviewsSort.val()
            }
        })
        .done(function (res) {
            if (!res || !res.success) {
                showFeedback($reviewFeedback, (res && res.message) || 'Erreur lors de la publication.', true);
                return;
            }
            $reviewForm[0].reset();
            $reviewNoteInput.val(0);
            paintStarPicker(0);
            $reviewForm.addClass('is-hidden');
            updateRatingStatsUI(res.stats);
            renderCommentsList(res.comments);
            showFeedback($reviewsListFeedback, res.message || 'Commentaire publié.', false);
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            showFeedback($reviewFeedback, res.message || 'Impossible de publier votre commentaire.', true);
        });
    });

    // ---- Tri des commentaires ----
    $reviewsSort.on('change', function () {
        clearFeedback($reviewsListFeedback);
        $.getJSON('includes/php/api_commentaires.php', {
            id_art: idArt,
            sort: $(this).val()
        })
        .done(function (res) {
            if (res && res.success) {
                updateRatingStatsUI(res.stats);
                renderCommentsList(res.comments);
            }
        });
    });

    // ---- Like d'un commentaire ----
    $reviewsList.on('click', '.btn-like-review', function () {
        clearFeedback($reviewsListFeedback);
        if (!isLoggedIn) {
            showFeedback($reviewsListFeedback, 'Connectez-vous pour indiquer qu’un avis est utile.', true);
            return;
        }

        const $btn = $(this);
        if ($btn.prop('disabled')) {
            return;
        }
        $btn.prop('disabled', true);
        const idCommentaire = Number($btn.data('comment-id'));

        $.ajax({
            url: 'includes/php/api_commentaires.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'toggle_like',
                csrf_token: csrfToken,
                id_commentaire: idCommentaire
            }
        })
        .done(function (res) {
            if (res && res.success) {
                $btn.toggleClass('is-liked', Boolean(res.liked));
                $btn.find('.like-count').text(res.likes_count);
            }
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            showFeedback($reviewsListFeedback, res.message || 'Erreur lors du vote.', true);
        })
        .always(function () {
            $btn.prop('disabled', false);
        });
    });

    // ---- Suppression d'un commentaire ----
    $reviewsList.on('click', '.review-delete-btn', function () {
        if (!window.confirm('Voulez-vous vraiment supprimer votre commentaire ?')) {
            return;
        }
        clearFeedback($reviewsListFeedback);
        const idCommentaire = Number($(this).data('comment-id'));

        $.ajax({
            url: 'includes/php/api_commentaires.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'delete',
                csrf_token: csrfToken,
                id_commentaire: idCommentaire,
                sort: $reviewsSort.val()
            }
        })
        .done(function (res) {
            if (res && res.success) {
                updateRatingStatsUI(res.stats);
                renderCommentsList(res.comments);
                showFeedback($reviewsListFeedback, res.message || 'Commentaire supprimé.', false);
            }
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            showFeedback($reviewsListFeedback, res.message || 'Impossible de supprimer ce commentaire.', true);
        });
    });

    // =========================================================================
    // SECTION QUESTIONS & RÉPONSES
    // =========================================================================

    function buildQuestionNode(node, depth) {
        const isReply = depth > 0;
        const visualDepth = Math.min(depth, 4);
        const replyCount = typeof node.reply_count === 'number'
            ? node.reply_count
            : (node.replies ? node.replies.length : 0);

        const $item = $('<article>')
            .addClass('qa-item ' + (isReply ? 'qa-reply' : 'qa-root'))
            .attr('data-question-id', node.id_question)
            .attr('data-depth', visualDepth);

        const $header = $('<div>').addClass('qa-item-header');
        $header.append(
            $('<span>')
                .addClass('qa-badge ' + (isReply ? 'qa-badge-reply' : 'qa-badge-question'))
                .text(isReply ? 'Réponse' : 'Question')
        );

        const $meta = $('<span>').addClass('qa-meta');
        $meta.append('Par ');
        $meta.append($('<strong>').text(node.author));
        $meta.append(' le ' + node.date_soumission);
        $header.append($meta);

        if (!isReply) {
            $header.append(
                $('<span>')
                    .addClass('qa-reply-counter')
                    .text(replyCount + (replyCount > 1 ? ' réponses' : ' réponse'))
            );
        }

        const $content = $('<p>').addClass('qa-content').text(node.contenu);

        const $actions = $('<div>').addClass('qa-actions');
        if (isLoggedIn) {
            $actions.append(
                $('<button>')
                    .attr('type', 'button')
                    .addClass('qa-btn-reply')
                    .attr('data-target-id', node.id_question)
                    .text('Répondre')
            );
        }
        if (node.is_mine) {
            $actions.append(
                $('<button>')
                    .attr('type', 'button')
                    .addClass('btn-delete-msg qa-btn-delete')
                    .attr('data-question-id', node.id_question)
                    .text('Supprimer')
            );
        }

        $item.append($header, $content, $actions);

        if (isLoggedIn) {
            const $replyForm = $('<form>')
                .addClass('qa-inline-reply-form is-hidden')
                .attr('data-parent-id', node.id_question);

            $replyForm.append(
                $('<textarea>')
                    .attr({
                        name: 'contenu',
                        rows: '2',
                        maxlength: '2000',
                        required: true,
                        placeholder: 'Écrire une réponse à ' + node.author + '...'
                    })
            );

            const $replyActions = $('<div>').addClass('qa-inline-reply-actions');
            $replyActions.append(
                $('<button>').attr('type', 'submit').addClass('btn-community-primary').text('Publier la réponse'),
                $('<button>').attr('type', 'button').addClass('btn-community-secondary qa-cancel-reply').text('Annuler')
            );

            $replyForm.append(
                $replyActions,
                $('<div>').addClass('community-feedback qa-inline-feedback').attr('aria-live', 'polite')
            );
            $item.append($replyForm);
        }

        if (node.replies && node.replies.length > 0) {
            const $children = $('<div>').addClass('qa-children');
            node.replies.forEach(function (child) {
                $children.append(buildQuestionNode(child, depth + 1));
            });
            $item.append($children);
        }

        return $item;
    }

    function renderQuestionsUI(data) {
        if (!data) return;

        const total = Number(data.total_questions) || 0;
        const answered = Number(data.answered_questions) || 0;
        $('#qa-total-count').text(total);
        $('#qa-summary-text').text(
            total + ' questions posées dont ' + answered + ' ayant une réponse. Tous les utilisateurs connectés peuvent répondre.'
        );

        $questionsList.empty();
        const list = data.questions || [];
        const searchTerm = getCurrentQaSearch();

        if (list.length === 0) {
            if (searchTerm !== '') {
                $questionsList.append(
                    $('<p>')
                        .addClass('community-empty')
                        .text('Aucune question trouvée pour « ' + searchTerm + ' ». Vous pouvez la poser ci-dessus.')
                );
            } else if (total === 0) {
                $questionsList.append(
                    $('<p>')
                        .addClass('community-empty')
                        .text('Aucune question posée pour le moment. Soyez le premier à en poser une !')
                );
            } else {
                $questionsList.append(
                    $('<p>')
                        .addClass('community-empty')
                        .text('Aucune question ne correspond à ce filtre.')
                );
            }
            return;
        }

        list.forEach(function (node) {
            $questionsList.append(buildQuestionNode(node, 0));
        });
    }

    function refreshQuestions() {
        const search = getCurrentQaSearch();
        $qaSearchClear.toggleClass('is-hidden', search === '');

        $.getJSON('includes/php/api_questions.php', {
            id_art: idArt,
            search: search,
            filter: getCurrentQaFilter()
        })
        .done(function (res) {
            if (res && res.success) {
                renderQuestionsUI(res);
            }
        });
    }

    // ---- Formulaire nouvelle question ----
    $toggleQuestionBtn.on('click', function () {
        $questionForm.toggleClass('is-hidden');
        clearFeedback($questionFeedback);
        if (!$questionForm.hasClass('is-hidden')) {
            $('#question-content').trigger('focus');
        }
    });

    $cancelQuestionBtn.on('click', function () {
        $questionForm.addClass('is-hidden');
        clearFeedback($questionFeedback);
    });

    $questionForm.on('submit', function (e) {
        e.preventDefault();
        clearFeedback($questionFeedback);

        const contenu = $.trim($('#question-content').val() || '');
        if (contenu === '') {
            showFeedback($questionFeedback, 'Veuillez saisir votre question.', true);
            return;
        }

        $.ajax({
            url: 'includes/php/api_questions.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'add',
                csrf_token: csrfToken,
                id_art: idArt,
                contenu: contenu,
                search: getCurrentQaSearch(),
                filter: getCurrentQaFilter()
            }
        })
        .done(function (res) {
            if (!res || !res.success) {
                showFeedback($questionFeedback, (res && res.message) || 'Erreur lors de la publication.', true);
                return;
            }
            $questionForm[0].reset();
            $questionForm.addClass('is-hidden');
            renderQuestionsUI(res);
            showFeedback($qaListFeedback, res.message || 'Question publiée.', false);
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            showFeedback($questionFeedback, res.message || 'Impossible de publier votre question.', true);
        });
    });

    // ---- Réponses imbriquées ----
    $questionsList.on('click', '.qa-btn-reply', function () {
        const $item = $(this).closest('.qa-item');
        const $form = $item.children('.qa-inline-reply-form');
        $form.toggleClass('is-hidden');
        if (!$form.hasClass('is-hidden')) {
            $form.find('textarea').trigger('focus');
        }
    });

    $questionsList.on('click', '.qa-cancel-reply', function () {
        const $form = $(this).closest('.qa-inline-reply-form');
        $form.addClass('is-hidden');
        clearFeedback($form.find('.qa-inline-feedback'));
    });

    $questionsList.on('submit', '.qa-inline-reply-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $feedback = $form.find('.qa-inline-feedback');
        clearFeedback($feedback);

        const parentId = Number($form.data('parent-id'));
        const contenu = $.trim($form.find('textarea[name="contenu"]').val() || '');
        if (contenu === '') {
            showFeedback($feedback, 'La réponse ne peut pas être vide.', true);
            return;
        }

        $.ajax({
            url: 'includes/php/api_questions.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'add',
                csrf_token: csrfToken,
                id_art: idArt,
                id_parent: parentId,
                contenu: contenu,
                search: getCurrentQaSearch(),
                filter: getCurrentQaFilter()
            }
        })
        .done(function (res) {
            if (!res || !res.success) {
                showFeedback($feedback, (res && res.message) || 'Erreur lors de la publication.', true);
                return;
            }
            renderQuestionsUI(res);
            showFeedback($qaListFeedback, res.message || 'Réponse publiée.', false);
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            showFeedback($feedback, res.message || 'Impossible de publier votre réponse.', true);
        });
    });

    // ---- Suppression question ou réponse ----
    $questionsList.on('click', '.qa-btn-delete', function () {
        if (!window.confirm('Voulez-vous vraiment supprimer ce message ?')) {
            return;
        }
        clearFeedback($qaListFeedback);
        const idQuestion = Number($(this).data('question-id'));

        $.ajax({
            url: 'includes/php/api_questions.php',
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'delete',
                csrf_token: csrfToken,
                id_question: idQuestion,
                search: getCurrentQaSearch(),
                filter: getCurrentQaFilter()
            }
        })
        .done(function (res) {
            if (res && res.success) {
                renderQuestionsUI(res);
                showFeedback($qaListFeedback, res.message || 'Message supprimé.', false);
            }
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            showFeedback($qaListFeedback, res.message || 'Impossible de supprimer ce message.', true);
        });
    });

    // ---- Recherche et filtrage en direct ----
    $qaSearchInput.on('input', function () {
        $qaSearchClear.toggleClass('is-hidden', getCurrentQaSearch() === '');
        clearTimeout(qaSearchTimer);
        qaSearchTimer = setTimeout(refreshQuestions, 250);
    });

    $qaSearchClear.on('click', function () {
        $qaSearchInput.val('');
        $(this).addClass('is-hidden');
        refreshQuestions();
    });

    $('input[name="qa_filter"]').on('change', function () {
        refreshQuestions();
    });

    // ---- Rendu initial depuis les données embarquées (source unique JS) ----
    const initialEl = document.getElementById('community-initial-data');
    if (initialEl) {
        try {
            const initialData = JSON.parse(initialEl.textContent || '{}');
            renderCommentsList(initialData.comments || []);
            renderQuestionsUI(initialData.questionsData || { total_questions: 0, answered_questions: 0, questions: [] });
        } catch (err) {
            console.error('Erreur chargement initial communauté:', err);
        }
    }
});
