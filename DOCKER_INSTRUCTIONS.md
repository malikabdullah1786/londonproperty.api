# How to run the application with Docker

This application is dockerized and can be run using `docker-compose`.

## Prerequisites

*   Docker
*   Docker Compose

## Running the application

1.  **Build and run the containers:**

    ```bash
    docker-compose up -d
    ```

2.  **Accessing the application:**

    The API will be available at `http://localhost:8080`.

    You can test it by making a GET request to `http://localhost:8080/?a=test`.

3.  **Accessing the database:**

    The MySQL database is exposed on port `3306`. You can connect to it using a database client with the following credentials:

    *   **Host:** `127.0.0.1`
    *   **Port:** `3306`
    *   **Username:** `user`
    *   **Password:** `password`
    *   **Database:** `lp_dashboard`

## Environment Variables

The following environment variables are used to configure the application. They are already set in the `docker-compose.yml` file, but you can customize them if needed.

### Web Service (`web`)

*   `DB_HOST`: The hostname of the database service. Defaults to `db`.
*   `DB_USER`: The username for the database connection. Defaults to `user`.
*   `DB_PASSWORD`: The password for the database connection. Defaults to `password`.
*   `DB_NAME`: The name of the database. Defaults to `lp_dashboard`.
*   `BASE_PATH`: The base path of the application inside the container. Defaults to `/var/www/html`.

### Database Service (`db`)

*   `MYSQL_DATABASE`: The name of the database to create. Defaults to `lp_dashboard`.
*   `MYSQL_USER`: The username for the MySQL user to create. Defaults to `user`.
*   `MYSQL_PASSWORD`: The password for the MySQL user. Defaults to `password`.
*   `MYSQL_ROOT_PASSWORD`: The root password for the MySQL server. Defaults to `rootpassword`.

## Stopping the application

To stop the application, run:

```bash
docker-compose down
```

This will stop and remove the containers. The database data will be persisted in a Docker volume named `db_data`. If you want to remove the volume as well, run `docker-compose down -v`.
