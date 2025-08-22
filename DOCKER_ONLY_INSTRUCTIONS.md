# How to run the application with Docker only (no Docker Compose)

Here is a step-by-step guide to run everything using only Docker commands.

## Prerequisites

*   You have Docker installed.
*   You are in the root directory of the project (where the `Dockerfile` is).

---

## Step 1: Create a Docker Network

First, create a dedicated network. This allows the application container and the database container to find and communicate with each other.

```bash
docker network create app-network
```

---

## Step 2: Start the MySQL Database Container

Next, start the MySQL container. This command will pull the `mysql:5.7` image, start a container named `mysql-db`, and attach it to the network you just created. It also sets up the database and user credentials.

**Important**: This command mounts the `lp_dashboard.sql` file from your current working directory into the container to initialize the database.

```bash
docker run -d \
  --name mysql-db \
  --network app-network \
  -e MYSQL_ROOT_PASSWORD=rootpassword \
  -e MYSQL_DATABASE=lp_dashboard \
  -e MYSQL_USER=user \
  -e MYSQL_PASSWORD=password \
  -v "$(pwd)/lp_dashboard.sql:/docker-entrypoint-initdb.d/lp_dashboard.sql" \
  mysql:5.7
```

---

## Step 3: Build the Application Image from the Dockerfile

Now, build the PHP application image using the `Dockerfile`. We'll tag it as `php-app`.

```bash
docker build -t php-app .
```

---

## Step 4: Run the Application Container

Finally, run the application container from the image you just built. This command will:
*   Connect the container to the `app-network`.
*   Map port 8080 on your machine to port 80 in the container.
*   **Specify the database credentials as environment variables**. Notice that `DB_HOST` is set to `mysql-db`, which is the name we gave our database container in Step 2.

```bash
docker run -d \
  -p 8080:80 \
  --name web-app \
  --network app-network \
  -e DB_HOST=mysql-db \
  -e DB_USER=user \
  -e DB_PASSWORD=password \
  -e DB_NAME=lp_dashboard \
  php-app
```

Your application should now be running and accessible at `http://localhost:8080`.

## How to Stop and Clean Up

To stop and remove the containers and the network, you can run the following commands:

```bash
# Stop the containers
docker stop web-app mysql-db

# Remove the containers
docker rm web-app mysql-db

# Remove the network
docker network rm app-network
```
