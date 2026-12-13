
pipeline {
    agent any

    options {
        timestamps()
    }

    stages {
        stage('PHP Syntax Check and Unit Tests') {
            steps {
                bat '''
                    docker run --rm -v "%WORKSPACE%:/app" -w /app php:8.3-cli sh -c "find . -type f -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l && php tests/unit.php"
                '''
            }
        }

        stage('Build Docker Image') {
            steps {
                bat 'docker build -t hms-web:%BUILD_NUMBER% .'
            }
        }

        stage('Deploy HMS') {
            steps {
                powershell '''
                    docker compose up -d --build

                    if ($LASTEXITCODE -ne 0) {
                        exit $LASTEXITCODE
                    }
                '''
            }
        }
    }
}
