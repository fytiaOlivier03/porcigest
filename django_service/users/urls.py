from django.urls import path

from .views import authenticate


urlpatterns = [
    path("authenticate", authenticate, name="internal-authenticate"),
]
