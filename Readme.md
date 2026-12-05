composer require slim/slim:"4.*"

composer require slim/psr7

composer require illuminate/database

"autoload": {
    "psr-4": {
        "App\\": "app/"
    }
}

composer dump-autoload