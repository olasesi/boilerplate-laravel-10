pipeline {
    agent any
    
    environment {
        IMAGE_NAME = 'laravel-api'
        IMAGE_TAG = 'latest'
    }
    
    stages {
        stage('Checkout') {
            steps {
                echo 'Checking out code...'
                checkout scm
            }
        }
        
        stage('Install Dependencies') {
            steps {
                echo 'Installing dependencies...'
                bat 'composer install --no-interaction --prefer-dist'
            }
        }
        
        stage('Run Tests') {
            steps {
                echo 'Running tests...'
                bat 'composer test'
            }
        }
        
        stage('Build Docker Image') {
            steps {
                echo 'Building Docker image...'
                bat "docker build -t ${IMAGE_NAME}:${IMAGE_TAG} ."
            }
        }
        
        stage('Deploy to Kubernetes') {
            steps {
                echo 'Deploying to Kubernetes...'
                bat 'kubectl apply -f k8s/local/'
                bat "kubectl set image deployment/laravel-api laravel-api=${IMAGE_NAME}:${IMAGE_TAG}"
                bat 'kubectl rollout status deployment/laravel-api'
            }
        }
    }
    
    post {
        success {
            echo '✅ Deployment successful!'
            echo 'Access your app at: http://localhost:30080'
        }
        failure {
            echo '❌ Deployment failed!'
        }
    }
}