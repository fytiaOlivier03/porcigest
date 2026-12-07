import getpass

from django.core.management.base import BaseCommand, CommandError
from django.db import IntegrityError

from users.models import User


class Command(BaseCommand):
    help = "Create a Django identity linked to an existing Laravel user ID."

    def add_arguments(self, parser) -> None:
        parser.add_argument("--external-id", type=int, required=True)
        parser.add_argument("--email", required=True)
        parser.add_argument("--name", required=True)
        parser.add_argument("--phone", default="")
        parser.add_argument("--role", default="agent")

    def handle(self, *args, **options) -> None:
        if options["external_id"] <= 0:
            raise CommandError("--external-id must be a positive Laravel user ID.")

        password = getpass.getpass("Mot de passe API : ")
        if not password or password != getpass.getpass("Confirmer le mot de passe API : "):
            raise CommandError("Les mots de passe sont vides ou ne correspondent pas.")

        try:
            User.objects.create_user(
                external_id=options["external_id"],
                email=options["email"],
                name=options["name"],
                phone=options["phone"],
                role=options["role"],
                password=password,
            )
        except (IntegrityError, ValueError) as error:
            raise CommandError(f"Could not create the identity: {error}") from error

        self.stdout.write(self.style.SUCCESS("Django identity created."))
