
pipeline {
    agent any

    options {
        timestamps()
    }

    stages {
        stage('PHP Syntax Check and Unit Tests') {
            steps {
                bat '''
                    docker run --rm -v "%WORKSPACE%:/app" -w /app php:8.2-cli sh -c "find . -type f -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l && php tests/unit.php"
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
                withCredentials([
                    string(
                        credentialsId: 'hms-db-password',
                        variable: 'HMS_DB_PASSWORD'
                    )
                ]) {
                    powershell '''
                        [System.IO.File]::WriteAllText(
                            ".env",
                            "HMS_DB_PASSWORD=$env:HMS_DB_PASSWORD"
                        )

                        docker compose up -d --build

                        if ($LASTEXITCODE -ne 0) {
                            exit $LASTEXITCODE
                        }
                    '''
                }
            }
        }
    }
}
