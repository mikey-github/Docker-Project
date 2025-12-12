<?php
// Connexion à la base de données
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_name = getenv('DB_NAME') ?: 'myapp';

// Lire le mot de passe depuis le secret Docker
$db_password = '';
if (file_exists('/run/secrets/db_password')) {
    $db_password = trim(file_get_contents('/run/secrets/db_password'));
}

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name",
        $db_user,
        $db_password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $db_connected = true;
} catch (PDOException $e) {
    $db_connected = false;
}

// Récupérer les films depuis TMDB API avec CURL
$movies = [];
$api_error = null;
$tmdb_api_key = '80e7f67a66b0d700ae7343c75ff56365';

try {
    $tmdb_url = "https://api.themoviedb.org/3/movie/now_playing?api_key=$tmdb_api_key&language=fr-FR&region=FR";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $tmdb_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($curl_error) {
        $api_error = "Erreur connexion API";
    } elseif ($http_code !== 200) {
        $api_error = "Erreur API";
    } elseif ($response) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $movies = array_slice($data['results'] ?? [], 0, 12);
        } else {
            $api_error = "Erreur données";
        }
    } else {
        $api_error = "Pas de réponse";
    }
} catch (Exception $e) {
    $api_error = "Erreur système";
}

// Fonction pour récupérer les trailers d'un film
function getMovieTrailer($movieId, $apiKey) {
    try {
        $trailerUrl = "https://api.themoviedb.org/3/movie/$movieId/videos?api_key=$apiKey&language=fr-FR";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $trailerUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        if ($response) {
            $data = json_decode($response, true);
            if (!empty($data['results'])) {
                foreach ($data['results'] as $video) {
                    if ($video['type'] === 'Trailer' && $video['site'] === 'YouTube') {
                        return $video['key'];
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Silencieusement
    }
    return null;
}

// Ajouter les trailers aux films
foreach ($movies as &$movie) {
    $movie['trailer'] = getMovieTrailer($movie['id'], $tmdb_api_key);
}

// Convertir les films en JSON pour JavaScript
$movies_json = json_encode($movies);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineMax - Films à l'affiche</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Lato', sans-serif;
        }
        
        .font-display {
            font-family: 'Montserrat', sans-serif;
        }
        
        .cinemax-red {
            color: #e50914;
        }
        
        .bg-cinemax-red {
            background-color: #e50914;
        }
        
        .movie-card-hover:hover .movie-img {
            transform: scale(1.1);
        }
        
        .movie-card-hover:hover .movie-overlay {
            opacity: 1;
        }
        
        .movie-overlay {
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .movie-img {
            transition: transform 0.4s ease;
        }
        
        .modal-hidden {
            display: none !important;
        }
        
        .modal-visible {
            display: flex !important;
        }
        
        .modal-backdrop {
            animation: fadeIn 0.3s ease;
        }
        
        .modal-content {
            animation: slideUp 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { 
                transform: translateY(20px);
                opacity: 0;
            }
            to { 
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body class="bg-white">
    <!-- Navigation -->
    <nav class="sticky top-0 z-50 bg-black shadow-lg">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <div class="font-display text-2xl font-black tracking-wider">
                <span class="cinemax-red">CINE</span><span class="text-white">MAX</span>
            </div>
            <ul class="flex gap-8 text-white">
                <li><a href="#affiche" class="hover:cinemax-red transition-colors font-medium">À l'affiche</a></li>
                <li><a href="#about" class="hover:cinemax-red transition-colors font-medium">À propos</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-gray-900 via-gray-800 to-black text-white py-20 px-6 relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-10 left-10 w-40 h-40 bg-red-600 rounded-full blur-3xl"></div>
            <div class="absolute bottom-10 right-10 w-40 h-40 bg-red-600 rounded-full blur-3xl"></div>
        </div>
        <div class="max-w-7xl mx-auto relative z-10 text-center">
            <h1 class="font-display text-5xl md:text-6xl font-black mb-4 tracking-tight">
                Bienvenue chez <span class="cinemax-red">CINEMAX</span>
            </h1>
            <p class="text-xl md:text-2xl font-light text-gray-300 tracking-wide">
                Découvrez les meilleurs films actuellement en salles
            </p>
        </div>
    </section>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-6 py-12">
        <!-- Status Bar -->
        <div class="bg-white border-l-4 border-red-600 rounded-lg shadow-md p-6 mb-8 flex flex-wrap gap-8">
            <div class="flex items-center gap-3">
                <div class="w-6 h-6 rounded-full bg-green-500 text-white flex items-center justify-center text-sm font-bold <?php echo empty($api_error) ? '' : 'bg-red-500'; ?>">
                    <?php echo empty($api_error) ? '✓' : '✗'; ?>
                </div>
                <span class="font-medium">API: <?php echo empty($api_error) ? 'En ligne' : 'Hors ligne'; ?></span>
            </div>
            <div class="flex items-center gap-3">
                <div class="w-6 h-6 rounded-full bg-green-500 text-white flex items-center justify-center text-sm font-bold <?php echo $db_connected ? '' : 'bg-red-500'; ?>">
                    <?php echo $db_connected ? '✓' : '✗'; ?>
                </div>
                <span class="font-medium">Base de données: <?php echo $db_connected ? 'Connectée' : 'Déconnectée'; ?></span>
            </div>
            <div class="flex items-center gap-3">
                <div class="w-6 h-6 rounded-full bg-green-500 flex items-center justify-center text-sm font-bold text-white">●</div>
                <span class="font-medium"><?php echo count($movies); ?> films trouvés</span>
            </div>
        </div>

        <!-- Error Message -->
        <?php if ($api_error): ?>
            <div class="bg-yellow-50 border-l-4 border-yellow-400 text-yellow-800 p-4 mb-8 rounded">
                <p class="font-medium">⚠️ Impossible de charger les films actuellement. Veuillez réessayer plus tard.</p>
            </div>
        <?php endif; ?>

        <!-- Section Title -->
        <div class="mb-12">
            <h2 class="font-display text-4xl font-black mb-4 relative inline-block">
                À L'AFFICHE
                <div class="absolute bottom-0 left-0 h-1 bg-gradient-to-r from-red-600 to-red-400 w-20"></div>
            </h2>
        </div>

        <!-- Movies Grid -->
        <?php if (empty($movies)): ?>
            <div class="text-center py-20">
                <h2 class="font-display text-3xl font-bold text-gray-800 mb-4">Aucun film disponible</h2>
                <p class="text-gray-600 text-lg"><?php echo $api_error ? 'Erreur lors du chargement des films' : 'Vérifiez votre connexion'; ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-6 mb-20">
                <?php foreach ($movies as $movie): ?>
                    <div class="movie-card-hover cursor-pointer group" onclick="openModal(<?php echo htmlspecialchars(json_encode($movie)); ?>)">
                        <!-- Poster Wrapper -->
                        <div class="relative w-full aspect-[2/3] rounded-lg overflow-hidden shadow-xl bg-gray-200 mb-4">
                            <?php if (!empty($movie['poster_path'])): ?>
                                <img src="https://image.tmdb.org/t/p/w500<?php echo htmlspecialchars($movie['poster_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($movie['title']); ?>"
                                     loading="lazy"
                                     class="movie-img w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-gray-300 to-gray-400 flex items-center justify-center text-gray-600">
                                    Pas de poster
                                </div>
                            <?php endif; ?>
                            
                            <!-- Overlay -->
                            <div class="movie-overlay absolute inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center">
                                <div class="w-16 h-16 bg-red-600 rounded-full flex items-center justify-center transform group-hover:scale-125 transition-transform">
                                    <span class="text-white text-2xl ml-1">▶</span>
                                </div>
                            </div>
                        </div>

                        <!-- Info -->
                        <div>
                            <h3 class="font-display font-bold text-sm line-clamp-2 text-gray-800 mb-2 group-hover:text-red-600 transition-colors">
                                <?php echo htmlspecialchars($movie['title']); ?>
                            </h3>
                            <div class="flex justify-between items-center text-xs text-gray-600">
                                <div class="flex items-center gap-1">
                                    <span class="text-red-600 font-bold">★</span>
                                    <span class="font-semibold text-gray-800"><?php echo number_format($movie['vote_average'], 1); ?></span>
                                </div>
                                <div class="text-gray-500">
                                    <?php 
                                    if (!empty($movie['release_date'])) {
                                        $date = new DateTime($movie['release_date']);
                                        echo $date->format('m/Y');
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal -->
    <div id="movieModal" class="modal-hidden fixed inset-0 bg-black/50 modal-backdrop z-50 justify-center items-center p-4" onclick="closeModal(event)">
        <div class="modal-content bg-white rounded-lg shadow-2xl w-full max-w-3xl max-h-[95vh] overflow-y-auto" onclick="event.stopPropagation()">
            <!-- Trailer Section -->
            <div id="trailerSection" class="relative w-full bg-black">
                <div id="trailerContainer" class="w-full aspect-video bg-black flex items-center justify-center">
                    <iframe id="trailerFrame" width="100%" height="100%" src="" title="Bande-annonce" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="display:none;"></iframe>
                    <div id="noTrailer" class="flex flex-col items-center justify-center w-full h-full text-white text-center">
                        <span class="text-6xl mb-4">🎬</span>
                        <p class="text-xl font-semibold">Bande-annonce non disponible</p>
                    </div>
                </div>
                <button onclick="closeModal()" class="absolute top-4 right-4 bg-red-600 hover:bg-red-700 text-white rounded-full w-10 h-10 flex items-center justify-center text-xl transition-colors z-10">
                    ✕
                </button>
            </div>

            <!-- Modal Content -->
            <div class="p-8">
                <!-- Title & Rating -->
                <div class="mb-6">
                    <h2 id="modalTitle" class="font-display text-4xl font-black text-gray-800 mb-3"></h2>
                    <div class="flex items-center gap-6 flex-wrap">
                        <div class="flex items-center gap-2">
                            <span class="text-3xl text-red-600">★</span>
                            <span id="modalRating" class="text-2xl font-bold text-gray-800"></span>
                            <span class="text-gray-600">/10</span>
                        </div>
                        <div id="modalDate" class="text-gray-600 font-medium"></div>
                        <div id="modalGenres" class="text-gray-600"></div>
                    </div>
                </div>

                <!-- Synopsis -->
                <div class="mb-8">
                    <h3 class="font-display font-bold text-lg text-gray-800 mb-3">Synopsis</h3>
                    <p id="modalOverview" class="text-gray-700 leading-relaxed text-justify"></p>
                </div>

                <!-- Metadata -->
                <div class="grid grid-cols-2 gap-6 mb-8 pb-8 border-b">
                    <div>
                        <h4 class="font-display font-bold text-gray-800 mb-2">Popularité</h4>
                        <p id="modalPopularity" class="text-gray-600"></p>
                    </div>
                    <div>
                        <h4 class="font-display font-bold text-gray-800 mb-2">Votes</h4>
                        <p id="modalVotes" class="text-gray-600"></p>
                    </div>
                </div>

                <!-- Action Button -->
                <button onclick="closeModal()" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-lg transition-colors">
                    Fermer
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-black text-white py-12 px-6 mt-20">
        <div class="max-w-7xl mx-auto text-center">
            <p class="text-gray-400">
                © 2025 CINEMAX | Données fournies par 
                <a href="https://www.themoviedb.org/" class="text-red-600 hover:text-red-500 transition-colors font-medium">The Movie Database</a> | 
                Containerisé avec 🐳 Docker
            </p>
        </div>
    </footer>

    <script>
        const movies = <?php echo $movies_json; ?>;

        function openModal(movie) {
            const modal = document.getElementById('movieModal');
            const trailerFrame = document.getElementById('trailerFrame');
            const noTrailer = document.getElementById('noTrailer');
            
            // Gérer le trailer
            if (movie.trailer) {
                trailerFrame.src = `https://www.youtube.com/embed/${movie.trailer}?autoplay=1`;
                trailerFrame.style.display = 'block';
                noTrailer.style.display = 'none';
            } else {
                trailerFrame.src = '';
                trailerFrame.style.display = 'none';
                noTrailer.style.display = 'flex';
            }
            
            // Title
            document.getElementById('modalTitle').textContent = movie.title;
            
            // Rating
            document.getElementById('modalRating').textContent = movie.vote_average.toFixed(1);
            
            // Date
            if (movie.release_date) {
                const date = new Date(movie.release_date);
                document.getElementById('modalDate').textContent = date.toLocaleDateString('fr-FR', { 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric' 
                });
            } else {
                document.getElementById('modalDate').textContent = 'Date non disponible';
            }
            
            // Genres
            document.getElementById('modalGenres').textContent = movie.genre_ids ? 
                `${movie.genre_ids.length} genre(s)` : '';
            
            // Overview
            document.getElementById('modalOverview').textContent = movie.overview || 'Aucune description disponible';
            
            // Popularity
            document.getElementById('modalPopularity').textContent = movie.popularity ? 
                movie.popularity.toFixed(0) + '%' : 'N/A';
            
            // Votes
            document.getElementById('modalVotes').textContent = movie.vote_count ? 
                movie.vote_count.toLocaleString('fr-FR') + ' votes' : 'N/A';
            
            // Show modal
            modal.classList.remove('modal-hidden');
            modal.classList.add('modal-visible');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(event) {
            const modal = document.getElementById('movieModal');
            const trailerFrame = document.getElementById('trailerFrame');
            
            // Si on clique sur le contenu de la modal (pas le fond), ne pas fermer
            if (event && event.target !== modal) {
                return;
            }
            
            // Arrêter la vidéo
            trailerFrame.src = '';
            
            // Fermer
            modal.classList.add('modal-hidden');
            modal.classList.remove('modal-visible');
            document.body.style.overflow = 'auto';
        }

        // Fermer au clic sur Échap
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modal = document.getElementById('movieModal');
                const trailerFrame = document.getElementById('trailerFrame');
                trailerFrame.src = '';
                modal.classList.add('modal-hidden');
                modal.classList.remove('modal-visible');
                document.body.style.overflow = 'auto';
            }
        });
    </script>
</body>
</html>