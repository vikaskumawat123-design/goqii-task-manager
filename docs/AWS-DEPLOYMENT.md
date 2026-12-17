# Optional Task 6 – AWS Deployment Runbook

**Status:** This is a runbook only. No live AWS resources have been created from this workspace. Deployment requires your AWS account, region, billing approval, DNS/TLS choices and credentials.

## Recommended small production layout

- React static build: S3 private bucket + CloudFront Origin Access Control (OAC).
- CodeIgniter 4 API: ECS Fargate service behind an Application Load Balancer (ALB), using the supplied backend Docker image.
- MySQL: Amazon RDS for MySQL in private subnets, automated backups enabled.
- Secrets: AWS Secrets Manager for database password, app encryption key, Gemini key (if enabled), and optional JWT secret.
- Logs: CloudWatch Logs; metrics and ALB health checks.
- Image registry: Amazon ECR.

## Deployment sequence

1. Create a VPC with public ALB subnets and private application/database subnets across at least two Availability Zones.
2. Create an RDS MySQL database in private subnets. Permit inbound 3306 only from the backend task security group.
3. Build `Dockerfile.backend` and push the image to ECR.
4. Create an ECS task definition. Inject environment secrets from Secrets Manager; do not place secrets in the image or source repository.
5. Run `php spark migrate` as a one-off migration task before switching the service to the new release.
6. Configure the ECS service behind an ALB target group. Use `/api/health` as the target health endpoint.
7. Build React with the public API URL, upload `frontend/dist` to a private S3 bucket, and serve it through CloudFront OAC.
8. Set `CORS_ALLOWED_ORIGINS` to the exact CloudFront application origin. Configure the trusted proxy/HTTPS termination first, then set `APP_FORCE_HTTPS=true` and `SESSION_SECURE=true` before production traffic.
9. Configure CloudWatch logs/alarms, RDS backups, database maintenance and a rollback image tag.
10. Verify registration, login, CRUD, 401/403, CSRF, filtering, pagination and database query plans against staging before production.

## Secrets and CI/CD

Store secrets in Secrets Manager and grant the ECS task role only the specific secret ARNs it needs. A GitHub Actions pipeline can run PHP syntax checks, PHPUnit, frontend tests/build, build/push images to ECR and update the ECS service. Use GitHub OIDC rather than long-lived AWS access keys.

## Evidence needed for the assessment

Do not mark Task 6 as deployed until you have an actual reachable staging URL, deployment logs, service names, storage/database details and proof of a successful smoke test. Fill these values in your README only after the deployment is complete.
