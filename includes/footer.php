        </div>
        <!-- End Content Wrapper -->
    </div>
    <!-- End Main Content -->
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    
    <script>
        // Confirmation de suppression
        document.querySelectorAll('.btn-delete').forEach(btn => { // Trouve tous les boutons "poubelle"
            btn.addEventListener('click', function(e) { // Écoute le clic
                if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) { // Demande confirmation
                    e.preventDefault(); // Annule la suppression si l'utilisateur clique sur "Annuler"
                }
            });
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => { // Démarre un chrono
            document.querySelectorAll('.alert').forEach(alert => { // Trouve les messages de succès/erreur
                const bsAlert = new bootstrap.Alert(alert); // Initialise l'objet Bootstrap
                bsAlert.close(); // Ferme automatiquement le message
            });
        }, 5000); // Temps : 5000ms = 5 secondes
    </script>
</body>
</html>
