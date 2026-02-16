pipeline {
    agent any
    
    environment {
        IMAGE_NAME = 'laravel-api'
        IMAGE_TAG = 'latest'
        NAMESPACE = 'laravel-local'
    }
    
    stages {
        stage('Checkout') {
            steps {
                echo '📥 Checking out code...'
                checkout scm
            }
        }
        
        stage('Install Dependencies') {
            steps {
                echo '📦 Installing PHP dependencies...'
                bat 'composer install --no-interaction --prefer-dist --optimize-autoloader'
            }
        }
        
        stage('Run Linter') {
            steps {
                echo '🔍 Running code linter...'
                bat 'composer lint'
            }
        }
        
        stage('Run Tests') {
            steps {
                echo '🧪 Running tests...'
                bat 'composer test'
            }
        }
        
        stage('Build Docker Image') {
            steps {
                echo '🐳 Building Docker image...'
                bat "docker build -t ${IMAGE_NAME}:${IMAGE_TAG} ."
                bat "docker tag ${IMAGE_NAME}:${IMAGE_TAG} ${IMAGE_NAME}:build-${BUILD_NUMBER}"
            }
        }
        
        stage('Deploy to Kubernetes') {
            steps {
                echo '☸️ Deploying to Kubernetes...'
                
                // Create namespace if it doesn't exist
                bat "kubectl create namespace ${NAMESPACE} || echo Namespace already exists"
                
                // Apply all Kubernetes configurations
                bat "kubectl apply -f k8s/local/"
                
                // Update the image
                bat "kubectl set image deployment/laravel-api laravel-api=${IMAGE_NAME}:${IMAGE_TAG} -n ${NAMESPACE}"
                
                // Wait for rollout to complete
                bat "kubectl rollout status deployment/laravel-api -n ${NAMESPACE} --timeout=5m"
            }
        }
        
        stage('Run Migrations') {
            steps {
                echo '🗄️ Running database migrations...'
                script {
                    // Get the first pod name
                    def podName = bat(
                        returnStdout: true,
                        script: "kubectl get pods -n ${NAMESPACE} -l app=laravel-api -o jsonpath=\"{.items[0].metadata.name}\""
                    ).trim()
                    
                    echo "Running migrations on pod: ${podName}"
                    
                    // Run migrations
                    bat "kubectl exec -n ${NAMESPACE} ${podName} -- php artisan migrate --force"
                }
            }
        }
        
        stage('Verify Deployment') {
            steps {
                echo '✅ Verifying deployment...'
                bat "kubectl get pods -n ${NAMESPACE}"
                bat "kubectl get services -n ${NAMESPACE}"
            }
        }
    }
    
    post {
        success {
            echo '✅ ========================================='
            echo '✅ Deployment Successful!'
            echo '✅ ========================================='
            echo '🌐 Application URL: http://localhost:30080'
            echo '📊 Kubernetes Dashboard:'
            bat "kubectl get all -n ${NAMESPACE}"
        }
        failure {
            echo '❌ ========================================='
            echo '❌ Deployment Failed!'
            echo '❌ ========================================='
            echo '📋 Rolling back deployment...'
            bat "kubectl rollout undo deployment/laravel-api -n ${NAMESPACE} || echo Rollback failed or not needed"
        }
        always {
            echo '🧹 Cleaning up workspace...'
            // Optional: Clean up old Docker images
            bat "docker image prune -f || echo Cleanup skipped"
        }
    }
}