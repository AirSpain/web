import {Members} from "@cristian9751/sky-portal-component-library";

export default function MembersPage({members}: {members : any}) {
    members = members.map((member : any) => {
        console.log(member)
        return {
            flag: member.country ? String(member.country.name).slice(0, 2).toUpperCase() :  '',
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
