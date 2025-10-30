<?php
define('TMDB_API_KEY', 'coloque sua chave_aqui');
define('TMDB_API_URL', 'https://api.themoviedb.org/3/');
 
function buscarFilmePorIdTMDB($tmdb_id) {
    $url = TMDB_API_URL . 'movie/' . $tmdb_id . '?api_key=' . TMDB_API_KEY . '&language=pt-BR';
 
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
 
    $data = json_decode($response, true);
 
    if (isset($data['id'])) {
        return $data;
    } else {
        return null;
    }
}

function getPosterBaseURL() {
    return 'https://image.tmdb.org/t/p/w500';
}

?>