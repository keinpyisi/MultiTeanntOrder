# Kubernetes Deployment Guide for F-Order
# F-Order Kubernetes デプロイメントガイド

This document provides a comprehensive guide and manifest templates for deploying the F-Order application to a Kubernetes (K8s) cluster.

---

## 🏗 High-Level Architecture
- **Frontend/Backend**: Apache + PHP 8.4 (Single container)
- **Database**: PostgreSQL 17
- **Cache/Session**: Redis
- **Ingress**: NGINX Ingress Controller (recommended)

---

## 📦 1. Containerization & Image Strategy

### Build the Image
You should use a production-ready Dockerfile (refining the one in `f_order_docker/Dockerfile`).

```bash
# Build for production
docker build -t your-registry.com/f-order-app:latest -f f_order_docker/Dockerfile .

# Push to your registry
docker push your-registry.com/f-order-app:latest
```

---

## ☸️ 2. Kubernetes Manifests

### 🔐 Secrets & ConfigMaps
Define your environment variables.

```yaml
# k8s/secret.yaml
apiVersion: v1
kind: Secret
metadata:
  name: f-order-secrets
type: Opaque
stringData:
  DB_PASSWORD: "your_password"
  APP_KEY: "base64:..."
---
# k8s/configmap.yaml
apiVersion: v1
kind: ConfigMap
metadata:
  name: f-order-config
data:
  DB_HOST: "f-order-db-service"
  DB_DATABASE: "f_order"
  REDIS_HOST: "f-order-redis-service"
```

### 🚀 Application Deployment
```yaml
# k8s/deployment.yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: f-order-app
spec:
  replicas: 2
  selector:
    matchLabels:
      app: f-order-app
  template:
    metadata:
      labels:
        app: f-order-app
    spec:
      containers:
      - name: app
        image: your-registry.com/f-order-app:latest
        ports:
        - containerPort: 80
        envFrom:
        - configMapRef:
            name: f-order-config
        - secretRef:
            name: f-order-secrets
        livenessProbe:
          httpGet:
            path: /health
            port: 80
          initialDelaySeconds: 30
        readinessProbe:
          httpGet:
            path: /health
            port: 80
          initialDelaySeconds: 5
```

### 🔌 Service & Ingress
```yaml
# k8s/service.yaml
apiVersion: v1
kind: Service
metadata:
  name: f-order-service
spec:
  selector:
    app: f-order-app
  ports:
  - port: 80
    targetPort: 80
---
# k8s/ingress.yaml
apiVersion: networking.k8s.io/v1
kind: Ingress
metadata:
  name: f-order-ingress
  annotations:
    cert-manager.io/cluster-issuer: "letsencrypt-prod"
spec:
  rules:
  - host: f-order.example.com
    http:
      paths:
      - path: /
        pathType: Prefix
        backend:
          service:
            name: f-order-service
            port:
              number: 80
```

---

## 🔄 3. Database Migrations
Run migrations as a one-time Job or Init-Container.

```yaml
# k8s/migration-job.yaml
apiVersion: batch/v1
kind: Job
metadata:
  name: f-order-migration
spec:
  template:
    spec:
      containers:
      - name: migration
        image: your-registry.com/f-order-app:latest
        command: ["php", "artisan", "migrate", "--force"]
        envFrom:
        - configMapRef:
            name: f-order-config
        - secretRef:
            name: f-order-secrets
      restartPolicy: OnFailure
```

---

## 📝 4. Deployment Steps

1. **Apply Configs**: `kubectl apply -f k8s/secret.yaml -f k8s/configmap.yaml`
2. **Setup DB/Redis**: (If not using managed services, deploy PostgreSQL and Redis instances).
3. **Run Migrations**: `kubectl apply -f k8s/migration-job.yaml`
4. **Deploy App**: `kubectl apply -f k8s/deployment.yaml -f k8s/service.yaml`
5. **Expose App**: `kubectl apply -f k8s/ingress.yaml`

---

## 💡 Notes
- **Storage**: Use PersistentVolumeClaims (PVC) for the `storage/` and `tenant/` directories if not using S3/External Storage.
- **Horizontal Auto-scaling**: Configure HPA based on CPU/Memory usage for high availability.
