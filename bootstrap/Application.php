<?php
try {
    $builder = new \DI\ContainerBuilder(\Tunacan\Core\Application::class);
    $builder->addDefinitions(
        array_merge(
            include(__DIR__ . '/../config/bootstrap.php'),
            include(__DIR__ . '/../config/profile.php')
        )
    );
    $builder->useAutowiring(true);
    $builder->useAttributes(true);
    return $builder->build();
} catch (\Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    die;
}
