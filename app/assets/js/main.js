/* ============================================================
   MémoCore - JavaScript Principal
   Sécurité anti-téléchargement + Interactivité
   ============================================================ */

document.addEventListener('DOMContentLoaded', function() {
    // ---- Blocage du clic droit ----
    document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    });

    // ---- Blocage de la sélection de texte sur les zones protégées ----
    document.querySelectorAll('.no-select, .pdf-viewer-container, .memoire-resume').forEach(function(el) {
        el.addEventListener('selectstart', function(e) {
            e.preventDefault();
            return false;
        });
    });

    // ---- Blocage CTRL+S, CTRL+P, CTRL+U ----
    document.addEventListener('keydown', function(e) {
        // CTRL+S
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            return false;
        }
        // CTRL+P (Imprimer)
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            return false;
        }
        // CTRL+U (Voir source)
        if (e.ctrlKey && e.key === 'u') {
            e.preventDefault();
            return false;
        }
        // F12 (DevTools)
        if (e.key === 'F12') {
            e.preventDefault();
            return false;
        }
    });

    // ---- Dropdown notifications ----
    var notifBell = document.getElementById('notif-bell');
    var notifDropdown = document.getElementById('notif-dropdown');

    if (notifBell && notifDropdown) {
        notifBell.addEventListener('click', function(e) {
            e.stopPropagation();
            notifDropdown.classList.toggle('show');
        });

        document.addEventListener('click', function() {
            notifDropdown.classList.remove('show');
        });

        notifDropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    // ---- Marquer notification comme lue au clic ----
    document.querySelectorAll('.notif-item.unread').forEach(function(item) {
        item.addEventListener('click', function() {
            var notifId = this.dataset.notifId;
            if (notifId) {
                fetch('api/mark_notification.php?id=' + notifId, {
                    method: 'POST',
                    credentials: 'same-origin'
                }).then(function() {
                    item.classList.remove('unread');
                    updateNotifBadge();
                });
            }
        });
    });

    // ---- Marquer toutes les notifications comme lues ----
    var markAllBtn = document.getElementById('mark-all-read');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function() {
            fetch('api/mark_all_notifications.php', {
                method: 'POST',
                credentials: 'same-origin'
            }).then(function() {
                document.querySelectorAll('.notif-item.unread').forEach(function(item) {
                    item.classList.remove('unread');
                });
                updateNotifBadge();
            });
        });
    }

    function updateNotifBadge() {
        var badge = document.querySelector('.notif-badge');
        var unreadCount = document.querySelectorAll('.notif-item.unread').length;
        if (badge) {
            if (unreadCount === 0) {
                badge.style.display = 'none';
            } else {
                badge.textContent = unreadCount;
            }
        }
    }

    // ---- Like Toggle (AJAX) ----
    document.querySelectorAll('.btn-like-toggle').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var memoireId = this.dataset.memoireId;
            var likeCountEl = this.querySelector('.like-count');
            
            fetch('api/toggle_like.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'memoire_id=' + memoireId,
                credentials: 'same-origin'
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (data.success) {
                    if (data.action === 'added') {
                        btn.classList.add('liked');
                        btn.querySelector('.like-icon').textContent = '❤️';
                    } else {
                        btn.classList.remove('liked');
                        btn.querySelector('.like-icon').textContent = '🤍';
                    }
                    if (likeCountEl) {
                        likeCountEl.textContent = data.total_likes;
                    }
                }
            });
        });
    });

    // ---- Mobile nav toggle ----
    var mobileToggle = document.getElementById('mobile-nav-toggle');
    var navMenu = document.getElementById('navbar-nav');
    if (mobileToggle && navMenu) {
        mobileToggle.addEventListener('click', function() {
            navMenu.classList.toggle('show');
        });
    }

    // ---- Auto-dismiss alerts ----
    document.querySelectorAll('.alert').forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // ---- Form validation ----
    document.querySelectorAll('form[data-validate]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var valid = true;
            form.querySelectorAll('[required]').forEach(function(field) {
                if (!field.value.trim()) {
                    field.style.borderColor = '#ef4444';
                    valid = false;
                } else {
                    field.style.borderColor = '';
                }
            });
            if (!valid) {
                e.preventDefault();
            }
        });
    });

    // ---- File upload preview ----
    var fileInput = document.getElementById('fichier_pdf');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            var fileName = this.files[0] ? this.files[0].name : '';
            var label = document.getElementById('file-label');
            if (label) {
                label.textContent = fileName || 'Choisir un fichier PDF';
            }
            // Vérifier la taille
            if (this.files[0] && this.files[0].size > 52428800) {
                alert('Le fichier ne doit pas dépasser 50 Mo.');
                this.value = '';
            }
            // Vérifier le type
            if (this.files[0] && this.files[0].type !== 'application/pdf') {
                alert('Seuls les fichiers PDF sont acceptés.');
                this.value = '';
            }
        });
    }

    // ---- Encadreur filter by filiere ----
    var filiereSelect = document.getElementById('filiere');
    var encadreurSelect = document.getElementById('encadreur_id');
    if (filiereSelect && encadreurSelect) {
        filiereSelect.addEventListener('change', function() {
            var filiere = this.value;
            fetch('api/get_encadreurs.php?filiere=' + encodeURIComponent(filiere))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    encadreurSelect.innerHTML = '<option value="">-- Choisir un encadreur --</option>';
                    data.forEach(function(enc) {
                        var opt = document.createElement('option');
                        opt.value = enc.id;
                        opt.textContent = enc.prenom + ' ' + enc.nom;
                        encadreurSelect.appendChild(opt);
                    });
                });
        });
    }
});
