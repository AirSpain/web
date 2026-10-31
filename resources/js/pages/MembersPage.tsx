import {Members} from "@cristian9751/sky-portal-component-library";

export default function MembersPage({members}: {members : any}) {
    members = members.map((member : any) => {
        return {
            flag: member.country_code ?? '',
            callsign: member.pilot_number ?? '',
            name:  member.name && member.surname ? `${member.name} ${member.surname}` : '',
            ivao: member.id_ivao ?? '',
            vatsim: member.id_vatsim ?? '',
            badge: '',
            base: ''
        }

    })


    return <Members members={members}></Members>
}
